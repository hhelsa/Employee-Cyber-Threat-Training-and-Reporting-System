<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: training stack — from db-migrations/changes/cyber/002.sql
 */
class m260419_120002_ectvs_002_training extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '002.sql');
    }

    public function safeDown()
    {
        echo "m260419_120002_ectvs_002_training cannot be reverted automatically.\n";
        return false;
    }
}
