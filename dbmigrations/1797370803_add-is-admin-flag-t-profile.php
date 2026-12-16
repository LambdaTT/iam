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

    $this->Table('IAM_PERMISSION_INTERDEPENDENCE')
      ->id('id_iam_permission_interdependence')
      ->fk('id_iam_permission_parent')
      ->fk('id_iam_permission_child')

      ->Foreign('id_iam_permission_parent')
      ->references('id_iam_permission')
      ->atTable('IAM_PERMISSION')
      ->onUpdate(DbVocab::FKACTION_CASCADE)
      ->onDelete(DbVocab::FKACTION_CASCADE)

      ->Foreign('id_iam_permission_child')
      ->references('id_iam_permission')
      ->atTable('IAM_PERMISSION')
      ->onUpdate(DbVocab::FKACTION_CASCADE)
      ->onDelete(DbVocab::FKACTION_CASCADE)
    ;
  }
}
