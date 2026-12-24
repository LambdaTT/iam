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

use InvalidArgumentException;
use SplitPHP\Database\Dao;
use SplitPHP\Service;
use SplitPHP\Exceptions\NotFound;

class Accessprofile extends Service
{

  private const PROFILE_TABLE = 'IAM_ACCESSPROFILE';
  private const PRMBRIDGE_TABLE = 'IAM_ACCESSPROFILE_PERMISSION';
  private const PERMISSION_TABLE = 'IAM_PERMISSION';

  // List all profiles, based on parameters.
  public function list(array $params = []): array
  {
    $prfTbName = self::PROFILE_TABLE;

    if (!$this->getService('iam/session')->isLoggedUserAdmin()) {
      $params['do_is_admin'] = 'N';
    }

    return $this->getDao($prfTbName)
      ->bindParams($params)
      ->find(
        "SELECT 
          id_iam_accessprofile, 
          ds_title, 
          ds_tag, 
          do_is_admin,
          dt_created, 
          ds_key 
        FROM `$prfTbName` "
      );
  }

  // Get, based on parameters, a single access profile on the database. If no profile were found, return null. 
  public function get(array $params = []): ?object
  {
    $prfTbName = self::PROFILE_TABLE;

    if (!$this->getService('iam/session')->isLoggedUserAdmin()) {
      $params['do_is_admin'] = 'N';
    }

    return $this->getDao($prfTbName)
      ->bindParams($params)
      ->first(
        "SELECT 
            prf.*, 
            CONCAT(usrc.ds_first_name, ' ', usrc.ds_last_name) as userCreated, 
            DATE_FORMAT(prf.dt_created, '%d/%m/%Y %T') as dtCreated,  
            CONCAT(usru.ds_first_name, ' ', usru.ds_last_name) as userUpdated, 
            DATE_FORMAT(prf.dt_updated, '%d/%m/%Y %T') as dtUpdated 
            FROM `$prfTbName` prf 
            LEFT JOIN `IAM_USER` usrc ON (usrc.id_iam_user = prf.id_iam_user_created) 
            LEFT JOIN `IAM_USER` usru ON (usru.id_iam_user = prf.id_iam_user_updated)"
      );
  }

  // Create a new access profile in the database, then returns its new register.
  public function create(array|object $data): object
  {
    if (!$this->getService('iam/session')->isLoggedUserAdmin()) {
      $data['do_is_admin'] = 'N';
    }

    // Removes forbidden fields from $data:
    $data = $this->getService('utils/misc')->dataBlacklist($data, [
      'id_iam_accessprofile',
      'ds_key',
      'do_active',
      'id_iam_user_created',
      'id_iam_user_updated',
      'dt_created',
      'dt_updated'
    ]);

    // Set default values:
    $data['ds_key'] = uniqid();
    $data['id_iam_user_created'] = $this->getService('iam/session')->getLoggedUser()?->id_iam_user;

    return $this->getDao(self::PROFILE_TABLE)->insert($data);
  }

  // Update access profiles in the database, based on parameters.
  public function upd(array $params, array|object $data): int
  {
    if (!$this->getService('iam/session')->isLoggedUserAdmin()) {
      $params['do_is_admin'] = 'N';
    }

    // Removes forbidden fields from $data:
    $data = $this->getService('utils/misc')->dataBlacklist($data, [
      'id_iam_accessprofile',
      'ds_key',
      'id_iam_user_created',
      'id_iam_user_updated',
      'dt_created',
      'do_active',
      'dt_updated'
    ]);

    // Set default values:
    $data['id_iam_user_updated'] = $this->getService('iam/session')->getLoggedUser()->id_iam_user;
    $data['dt_updated'] = date('Y-m-d H:i:s');

    // Perform Access Profile update:
    return $this->getDao(self::PROFILE_TABLE)
      ->bindParams($params)
      ->update($data);
  }

  // Delete access profiles in the database, based on parameters.
  public function remove(array $params = []): int
  {
    if (!$this->getService('iam/session')->isLoggedUserAdmin()) {
      $params['do_is_admin'] = 'N';
    }

    return $this->getDao(self::PROFILE_TABLE)
      ->bindParams($params)
      ->delete();
  }

  public function permissionsArrangement(array $prfFilter): array
  {
    if (empty($prfId = $this->get($prfFilter)?->id_iam_accessprofile)) return [];

    if($this->getService('iam/session')->isLoggedUserAdmin()) {
      $onlyAdmins = ['Y', 'N'];
    } else {
      $onlyAdmins = ['N'];
    }
    $arrangement =  $this->getDao(self::PRMBRIDGE_TABLE)
      ->filter('prfId')->equalsTo($prfId)
      ->and('onlyAdmins')->in($onlyAdmins)
      ->find("iam/permissions/arrangement");

    $finalSet = [];
    foreach ($arrangement as $prm) {
      if (!array_key_exists($prm->ds_tag, $finalSet)) {
        $p = clone $prm;
        unset($p->ds_parent_tag);
        $p->parents = [];
        $finalSet[$prm->ds_tag] = $p;
      }
      if (!empty($prm->ds_parent_tag))
        $finalSet[$prm->ds_tag]->parents[] = $prm->ds_parent_tag;
    }
    return array_values($finalSet);
  }

  public function clearPermissions(array $prfFilters = []): bool
  {
    if (empty($prfId = $this->get($prfFilters)?->id_iam_accessprofile))
      throw new NotFound("Perfil de acesso não encontrado.");

    return $this->getDao(self::PRMBRIDGE_TABLE)
      ->filter('id_iam_accessprofile')->equalsTo($prfId)
      ->delete() > 0;
  }

  /**
   * Idempotently attaches permissions to profiles. Returns a list with the new attachments objects.
   * @param array $prfFilters 
   * @param array|string $prmTags 
   * @return array|object 
   * @throws NotFound 
   */
  public function attachPermissions(array $prfFilters = [], array|string $prmTags = []): array|object
  {
    $this->setTagsUp($prmTags, 'parents');
    if (empty($prmTags)) return [];

    $affectedProfiles = $this->list($prfFilters);
    if (empty($affectedProfiles)) throw new NotFound("Nenhum perfil de acesso encontrado.");

    $resultingSet = [];
    Dao::flush(); // <== Já passou por todas as verificações e data-gatherings com throw. Necessário para que permissões remanescentes não sejam removidas em findAttachablePermissionTags()
    foreach ($affectedProfiles as $profile) {
      $prmIds = $this->resolvePermissionIds($profile, $prmTags);
      if (empty($prmIds)) continue;

      $sets = array_map(
        fn($prm) => [
          'id_iam_accessprofile' => $profile->id_iam_accessprofile,
          'id_iam_permission' => $prm
        ],
        $prmIds
      );
      $resultingSet = array_merge($resultingSet, $sets);
    }

    if (empty($resultingSet)) return [];

    return $this->getDao(self::PRMBRIDGE_TABLE)
      ->insert($resultingSet);
  }

  public function detachPermissions(array $prfFilters = [], array|string $prmTags = []): int
  {
    $this->setTagsUp($prmTags, 'children');
    if (empty($prmTags)) return 0;

    $prfIds = array_column(
      $this->list($prfFilters),
      'id_iam_accessprofile'
    );
    if (empty($prfIds)) throw new NotFound("Nenhum perfil de acesso encontrado.");

    $prmIds = array_column(
      $this->getService('iam/permission')->list(['ds_tag' => '$in|' . implode('|', $prmTags)]),
      'id_iam_permission'
    );

    if (empty($prmIds)) throw new NotFound("As permissões solicitadas não foram encontradas.");

    return $this->getDao(self::PRMBRIDGE_TABLE)
      ->filter('id_iam_accessprofile')->in($prfIds)
      ->and('id_iam_permission')->in($prmIds)
      ->delete();
  }

  public function normalizeTagList(array|string $tags): array
  {
    return array_filter(
      is_string($tags) ?
        [$this->normalizeSingleTag($tags)] :
        array_map(fn($t) => $this->normalizeSingleTag($t), $tags)
    );
  }

  public function normalizeSingleTag(string $tag): ?string
  {
    $normalized = strtolower(trim($tag));

    return $normalized === '0' || !empty($normalized) ? $normalized : null;
  }

  /**
   * Filters attaching permission tags removing the ones which already are attached to the identified profiles.
   * Provides idempotency for the permission attachment to profiles.
   * @param object $profile 
   * @param array|string $prmTags 
   * @return array 
   */
  private function findAttachablePermissionTags(object $profile, array|string $prmTags = []): array
  {
    $currentSetup = $this->permissionsArrangement(['id_iam_accessprofile' => $profile->id_iam_accessprofile]);

    $attachedTags = array_map(
      fn($p) => $p->ds_tag,
      array_filter($currentSetup, fn($p) => $p->attached == 'Y')
    );

    return array_values(array_diff($prmTags, $attachedTags));
  }

  private function setTagsUp(string|array &$prmTags, string $vector = 'parents'): void
  {
    if (!in_array($vector, ['parents', 'children']))
      throw new InvalidArgumentException("Invalid vector specified");

    $this->getService('iam/permission')->validateTags($prmTags);

    $resolverName = "resolve" . ucfirst($vector);

    $parentTags = array_map(
      fn($p) => $p->ds_tag,
      $this->getService('iam/permission')->$resolverName($prmTags)
    );

    $prmTags = array_merge($prmTags, $parentTags);
  }

  private function resolvePermissionIds(object $profile, array $prmTags): array
  {
    $toAttach = $this->findAttachablePermissionTags($profile, $prmTags);
    if (empty($toAttach)) return [];

    return array_column(
      $this->getService('iam/permission')->list(['ds_tag' => '$in|' . implode('|', $toAttach)]),
      'id_iam_permission'
    );
  }
}
