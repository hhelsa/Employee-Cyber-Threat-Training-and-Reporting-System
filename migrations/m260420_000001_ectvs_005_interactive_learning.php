<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: interactive learning stack — from db-migrations/changes/cyber/005.sql
 */
class m260420_000001_ectvs_005_interactive_learning extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '005.sql');
    }

    public function safeDown()
    {
        echo "m260420_000001_ectvs_005_interactive_learning cannot be reverted automatically.\n";
        return false;
    }
}

