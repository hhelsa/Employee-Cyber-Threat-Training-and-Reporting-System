<?php

use app\components\CyberMigrationHelper;
use yii\db\Migration;

/**
 * ECTVS: add training awareness video URL — from db-migrations/changes/cyber/006.sql
 */
class m260427_000001_ectvs_008_training_video_url extends Migration
{
    public function safeUp()
    {
        CyberMigrationHelper::executePostgreSqlFile($this->db, '006.sql');
    }

    public function safeDown()
    {
        echo "m260427_000001_ectvs_008_training_video_url cannot be reverted automatically.\n";
        return false;
    }
}

