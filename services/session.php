<?php
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//                                                                                                                                                                //
// IAM Preset for DynamoPHP                                                                                                                                       //
//                                                                                                                                                                //
// IAM is an alias for Identity and Access Manager, which manages user's authentication, permissions, access profiles and teams within an application.            //
// Many apps use this kind of functionality and this is a complete ready-to-work preset, that you can import into your DynamoPHP application.                     //
//                                                                                                                                                                //
// See more info about it at: https://github.com/gabriel-guelfi/IAM                                                                                               //
//                                                                                                                                                                //
// MIT License                                                                                                                                                    //
//                                                                                                                                                                //
// Copyright (c) 2021 Dynamo PHP Community                                                                                                                        //
//                                                                                                                                                                //
// Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to          //
// deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or         //
// sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:                            //
//                                                                                                                                                                //
// The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.                                 //
//                                                                                                                                                                //
// THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,FITNESS     //
// FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY           //
// WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.     //
//                                                                                                                                                                //
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

namespace Iam\Services;

use SplitPHP\Service;
use SplitPHP\Utils;
use SplitPHP\Request;
use SplitPHP\Exceptions\BadRequest;
use SplitPHP\Exceptions\FailedValidation;
use SplitPHP\Exceptions\Unauthorized;
use Exception;

class Session extends Service
{
  public function __construct()
  {
    include_once ROOT_PATH . "/core/kernel/class.request.php";
  }
  // Performs the user authentication:
  public function authenticate(bool $update = true): bool
  {
    // Retrieves session data. If no session is found, the authentication fails.
    $session = $this->get();
    if (empty($session)) return false;

    // Get logged user data. If user is invalid or inactive, shut down session.
    // simpleGet (raw row) instead of get(): authenticate() runs on every request and only needs
    // do_active here; get() is the heavy, access-control-filtered read whose internal admin check
    // loops back through getLoggedUser() (mutual recursion).
    $user = $this->getService('iam/user')->simpleGet(['id_iam_user' => $session->id_iam_user]);
    if (empty($user) || $user->do_active != 'Y') {
      $this->logout();
      return false;
    }

    // If an expirable session is idle for half an hour or more, shut down session.
    if ($this->isSessionExpired()) {
      $this->logout();
      return false;
    }

    if ($update) $this->updSession();

    return true;
  }

  // Performs login for an user identified by credentials.
  public function login(array $params): object
  {
    // Checks credentials sent by the client.
    if (empty($params['ds_password']) || empty($params['username']))
      throw new BadRequest("Forneça as credenciais corretamente.");

    // Get user information based on sent credentials.
    $credentials = [
      "ds_email" => '$startFilterGroup|' . $params['username'],
      "ds_phone1" => '$or|' . $params['ds_phone1'],
      "ds_phone2" => '$or|' . $params['ds_phone2'],
      "ds_username" => '$endFilterGroup$or|' . $params['username'],
      "do_active" => 'Y'
    ];

    $user = $this->getService('iam/user')->simpleGet($credentials);

    // Check if the credentials refers to a valid user and if the password matches.
    if (empty($user) || !password_verify($params['ds_password'], $user->ds_password))
      throw new Unauthorized("Não foi possível fazer login com as credenciais fornecidas.");

    // Performs login, creating a session for the user identified.
    $session = $this->create($user);

    $this->createDeviceSession($session);

    return $session;
  }

  // Performs login for an user identified by credentials sent by an SSO
  public function loginSSO(string $credentials): object
  {
    // Retrieves credentials from token sent by SSO
    $credentials = unserialize(Utils::dataDecrypt($credentials, APP_SECRET));

    // Checks if the application's secret key, only known by the SSO and the application itself is correct. 
    if (empty($credentials) || $credentials['applicationSecret'] != APP_SECRET)
      throw new Unauthorized("Invalid credentials");

    // Get user data. If no user were found, throws exception.
    $usr = $this->getService('iam/user')->simpleGet(['id_sso_userid' => $credentials['userID']]);
    if (empty($usr)) throw new Unauthorized("Invalid user");

    // Performs login, creating a session for the user identified.
    $session = $this->create($usr, $credentials['ssoSessionKey']);

    $this->createDeviceSession($session);

    return $session;
  }

  public function loginByAuthToken(string $token): object
  {
    $user = $this->getService('iam/user')->simpleGet(['ds_key' => Utils::dataDecrypt($token, APP_SECRET)]);
    if (empty($user)) throw new FailedValidation("Não foi possível efetuar o login.");

    $session = $this->create($user);

    if (!empty($session)) $this->getService('iam/authtoken')->consume($token);

    $this->createDeviceSession($session);

    return $session;
  }

  // Shut down an user session
  public function logout(?string $token = null): bool
  {
    // Consumes autologin token:
    if (!empty($token)) $this->getService('iam/authtoken')->consume($token);

    // Identify session key sent by the client.
    $sessionKey = $this->getKey();
    if (empty($sessionKey)) return false;

    // Deletes user session from the database.
    $this->remove(["ds_key" => $sessionKey]);
    return true;
  }

  // Get data from the current logged user.
  public function getLoggedUser(): ?object
  {
    // Get data from the current session
    $session = $this->get();
    if (empty($session)) return null;

    // Get user based on session's data.
    $user = $this->getService('iam/user')->get(['id_iam_user' => $session->id_iam_user], false);
    if (empty($user) || $user->do_active != 'Y') {
      $this->logout();
      return null;
    }

    // Check id session expired:
    if ($this->isSessionExpired()) {
      $this->logout();
      return null;
    }

    return $user;
  }

  public function isLoggedUserAdmin(): bool
  {
    return $this->getService('iam/user')->isUserAdmin($this->getLoggedUser());
  }

  // Get data from the current session. If no session were found, returns null.
  public function get(): ?object
  {
    // Identify session key sent by the client.
    $sessionKey = $this->getKey();

    if (empty($sessionKey)) return null;

    // Check if the session credentials are valid.
    $this->validateCredentials();

    // Retrieves session data from the database. If no session were found, returns null.
    return $this->getDao('IAM_SESSION')
      ->filter('ds_key')->equalsTo($sessionKey)
      ->first();
  }

  private function create(object $user, ?string $ssoSessionKey = null): object
  {
    // Remove all previous user sessions:
    if ($user->do_multi_session != 'Y') {
      $this->remove([
        "id_iam_user" => $user->id_iam_user
      ]);
    }

    // Create new session:
    $session = $this->getDao('IAM_SESSION')
      ->insert([
        "ds_key" => "ses-" . uniqid(),
        "ds_sso_session_key" => $ssoSessionKey,
        "id_iam_user" => $user->id_iam_user,
        "ds_ip" => Request::getUserIP()
      ]);

    // Register login: 
    $params = ["id_iam_user" => $user->id_iam_user];
    $data = ['dt_last_access' => date('Y-m-d H:i:s')];
    $this->getService('iam/user')->updUser($params, $data);
    return $session;
  }

  // Updates the current session.
  private function updSession(): bool
  {
    // Identify session key sent by the client.
    $sessionKey = $this->getKey();

    if (empty($sessionKey)) return false;

    $data = [
      'dt_updated' => date('Y-m-d H:i:s')
    ];

    return !empty($this->getDao('IAM_SESSION')
      ->filter('ds_key')->equalsTo($sessionKey)
      ->update($data));
  }

  // Check if the session credentials are valid.
  private function validateCredentials(): void
  {
    // Defines the rules for valid session's key and XSRF token.
    $validRules = [
      "ds_key" => (object) [
        "dataType" => 'string',
        "pattern" => '/ses\-([a-z]|[0-9]){13}/m',
        "length" => 17
      ]
    ];

    // Identify session key sent by the client.
    $sessionKey = $this->getKey();

    // Check if the session's key and/or XSRF token sent by the client match the defined rules.
    $params = [];
    if (!empty($sessionKey)) $params['ds_key'] = $sessionKey;

    if (Utils::validateData($validRules, $params) == false) throw new BadRequest("Invalid input.");
  }

  // Deletes user sessions from the database, based on parameters.
  private function remove(array $params): int
  {
    // If no parameter is passed, throws exception.
    if (empty($params)) throw new Exception("Removal params required.");

    return $this->getDao('IAM_SESSION')
      ->bindParams($params)
      ->delete();
  }

  // Identify session key sent by the client via the unified request context.
  // Request::$context is auto-populated from HTTP headers and cookies in
  // Request::__construct(). Endpoints that cannot set headers (e.g. SSE)
  // may call Request::setContext('iam_session_key', $value) before authenticate().
  private function getKey(): mixed
  {
    return Request::getContext('iam_session_key');
  }

  private function isSessionExpired(): bool
  {
    // Get Session Data:
    $session = $this->get();

    // Get logged user data:
    $user = $this->getService('iam/user')->simpleGet(['id_iam_user' => $session->id_iam_user]);
    if ($user->nr_session_timeout == null) return false;

    $sessionTimeout = $user->nr_session_timeout;

    // Check if session is expired:
    return (!empty($session->dt_updated) && (time() - strtotime($session->dt_updated) > $sessionTimeout)) || (empty($session->dt_updated) && (time() - strtotime($session->dt_created) > $sessionTimeout));
  }

  private function createDeviceSession(object $session): void
  {
    $deviceKey = $this->getService('iam/device')->getDeviceKey();

    if (!empty($deviceKey)) {
      $device = $this->getService('iam/device')->get(['ds_key' => $deviceKey]);

      if (empty($device)) $device = $this->getService('iam/device')->create($deviceKey);

      $this->getService('iam/devicesession')->create($session->id_iam_session, $device->id_iam_device);
    }
  }
}
