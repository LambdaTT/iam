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
      ->fk('id_iam_permission')
      ->string('ds_parent_tag', 100)

      ->Foreign('id_iam_permission')
      ->references('id_iam_permission')
      ->atTable('IAM_PERMISSION')
      ->onUpdate(DbVocab::FKACTION_CASCADE)
      ->onDelete(DbVocab::FKACTION_CASCADE)

      ->Foreign('ds_parent_tag')
      ->references('ds_tag')
      ->atTable('IAM_PERMISSION')
      ->onUpdate(DbVocab::FKACTION_CASCADE)
      ->onDelete(DbVocab::FKACTION_CASCADE)
    ;

    $this->Table('IAM_PERMISSION')
      ->string('do_onlyadmins', 1)->setDefaultValue('N')
    ;
  }
}
