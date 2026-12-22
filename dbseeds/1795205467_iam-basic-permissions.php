<?php

namespace Iam\Seeds;

use SplitPHP\DbManager\Seed;

class IamBasicPermissions extends Seed
{
  public function apply()
  {
    /**
     * Here goes your seed's statements. For example, the following code
     * populates a table called 'Person', with 100 rows, passing along the desired values and patterns
     * in each field:
     */

    $this->SeedTable('IAM_PERMISSION', batchSize: 1)
      ->onField('ds_title')->setFixedValue('Ler Informações de Usuários')
      ->onField('ds_tag')->setFixedValue('iam.users.read')
      ->onField('do_onlyadmins')->setFixedValue('N')
    ;

    $this->SeedTable('IAM_PERMISSION', batchSize: 1)
      ->onField('ds_title')->setFixedValue('Gerenciar Informações de Usuários')
      ->onField('ds_tag')->setFixedValue('iam.users.manage')
      ->onField('do_onlyadmins')->setFixedValue('Y')
    ;

    $this->SeedTable('IAM_PERMISSION', batchSize: 1)
      ->onField('ds_title')->setFixedValue('Ler Informações de Perfis de Acesso')
      ->onField('ds_tag')->setFixedValue('iam.accessprofiles.read')
      ->onField('do_onlyadmins')->setFixedValue('N')
    ;

    $this->SeedTable('IAM_PERMISSION', batchSize: 1)
      ->onField('ds_title')->setFixedValue('Gerenciar Informações de Perfis de Acesso')
      ->onField('ds_tag')->setFixedValue('iam.accessprofiles.manage')
      ->onField('do_onlyadmins')->setFixedValue('Y')
    ;
  }
}
