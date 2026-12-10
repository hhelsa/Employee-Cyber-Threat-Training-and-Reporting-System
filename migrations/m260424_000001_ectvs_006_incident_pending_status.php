<?php

use yii\db\Migration;

class m260424_000001_ectvs_006_incident_pending_status extends \yii\db\Migration
{
    public function safeUp()
    {
        return false; // disable transactional migration
    }

    public function up()
    {
        $this->execute("ALTER TYPE ectvs_incident_status ADD VALUE IF NOT EXISTS 'pending';");
        $this->execute("ALTER TABLE incident_report ALTER COLUMN status SET DEFAULT 'pending';");
    }

    public function down()
    {
        // optional rollback logic
    }
}