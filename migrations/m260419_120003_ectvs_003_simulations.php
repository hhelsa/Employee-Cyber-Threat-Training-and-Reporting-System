<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: simulation campaigns — from db-migrations/changes/cyber/003.sql
 */
class m260419_120003_ectvs_003_simulations extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '003.sql');
    }

    public function safeDown()
    {
        echo "m260419_120003_ectvs_003_simulations cannot be reverted automatically.\n";
        return false;
    }
}
