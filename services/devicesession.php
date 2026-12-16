<?php

namespace Iam\Services;

use SplitPHP\Database\Sqlobj;
use SplitPHP\Service;

class Devicesession extends Service
{
  const TABLE = "IAM_DEVICE_SESSION";

  public function list(array $params = []): array|Sqlobj
  {
    return $this->getDao(self::TABLE)
      ->bindParams($params)
      ->find();
  }

  public function get(array $params = []): ?object
  {
    return $this->getDao(self::TABLE)
      ->bindParams($params)
      ->first();
  }

  public function create(int $sessionId, int $deviceId): object
  {
    $data = [];
    // Set default values
    $data['ds_key'] = 'dvs-' . uniqid();
    $data['id_iam_session'] = $sessionId;
    $data['id_iam_device'] = $deviceId;
    return $this->getDao(self::TABLE)->insert($data);
  }

  public function remove(array $params): int|Sqlobj
  {
    return $this->getDao(self::TABLE)
      ->bindParams($params)
      ->delete();
  }
}
