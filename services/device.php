<?php

namespace Iam\Services;

use SplitPHP\Database\Sqlobj;
use SplitPHP\Service;
use SplitPHP\Utils;

class Device extends Service
{
  const TABLE_DEVICE = "IAM_DEVICE";

  public function list(array $params = []): array|Sqlobj
  {
    return $this->getDao(self::TABLE_DEVICE)
      ->bindParams($params)
      ->find();
  }

  public function get(array $filters): ?object
  {
    return $this->getDao(self::TABLE_DEVICE)
      ->bindParams($filters)
      ->first();
  }

  public function create(?string $key = null): object
  {
    // Set default values
    $data['ds_key'] = $key ?? 'dvc-' . uniqid();
    $data['tx_useragent_info'] = $_SERVER['HTTP_USER_AGENT'] ?? null;
    return $this->getDao(self::TABLE_DEVICE)->insert($data);
  }

  public function remove(array $params): int|Sqlobj
  {
    return $this->getDao(self::TABLE_DEVICE)
      ->bindParams($params)
      ->delete();
  }

  public function getDeviceKey(): ?string
  {
    $key = null;
    if (!empty($_SERVER['HTTP_IAM_DEVICE_KEY'])) {
      $key = $_SERVER['HTTP_IAM_DEVICE_KEY'];
    } else if (!empty($_COOKIE['iam_device_key'])) {
      $key = $_COOKIE['iam_device_key'];
    }

    $key = $key ? Utils::dataDecrypt($key, APP_SECRET) : null;

    return $key;
  }

  public function getDeviceOfUser(array $filters): ?object
  {
    return $this->getDao(self::TABLE_DEVICE)
      ->bindParams($filters)
      ->first('iam/devices/ofusers');
  }

  public function getDevicesOfUser(array $filters): array|Sqlobj
  {
    return $this->getDao(self::TABLE_DEVICE)
      ->bindParams($filters)
      ->find('iam/devices/ofusers');
  }
}
