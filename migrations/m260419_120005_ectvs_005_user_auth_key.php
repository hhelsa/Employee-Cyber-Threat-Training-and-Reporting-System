<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: user.auth_key — from db-migrations/changes/cyber/005.sql
 */
class m260419_120005_ectvs_005_user_auth_key extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '005.sql');
    }

    public function safeDown()
    {
        echo "m260419_120005_ectvs_005_user_auth_key cannot be reverted automatically.\n";
        return false;
    }
}
