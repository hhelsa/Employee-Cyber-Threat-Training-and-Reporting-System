<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: incidents, alerts, audit — from db-migrations/changes/cyber/004.sql
 */
class m260419_120004_ectvs_004_incidents_alerts_audit extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '004.sql');
    }

    public function safeDown()
    {
        echo "m260419_120004_ectvs_004_incidents_alerts_audit cannot be reverted automatically.\n";
        return false;
    }
}
