<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: departments, users, login OTP — from {@see CyberMigrationHelper::getCyberSqlBasePath()}/001.sql
 */
class m260419_120001_ectvs_001_core_identity extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '001.sql');
    }

    public function safeDown()
    {
        echo "m260419_120001_ectvs_001_core_identity cannot be reverted automatically.\n";
        return false;
    }
}
