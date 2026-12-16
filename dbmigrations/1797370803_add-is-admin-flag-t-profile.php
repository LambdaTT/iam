<?php

namespace Iam\Migrations;

use SplitPHP\DbManager\Migration;
use SplitPHP\Database\DbVocab;

class AddIsAdminFlagTProfile extends Migration
{
  public function apply()
  {
    $this->Table('IAM_ACCESSPROFILE')
      ->string('do_is_admin', 1)->setDefaultValue('N');

    $this->Table('IAM_PERMISSION')
      ->fk('id_iam_permission_dependency')
      ->Foreign('idiam_permission_dependency')
      ->references('id_iam_permission')
      ->atTable('IAM_PERMISSION')
      ->onUpdate(DbVocab::FKACTION_CASCADE)
      ->onDelete(DbVocab::FKACTION_CASCADE);
  }
}
