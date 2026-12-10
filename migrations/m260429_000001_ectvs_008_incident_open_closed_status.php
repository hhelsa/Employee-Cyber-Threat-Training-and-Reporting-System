<?php

use yii\db\Migration;

class m260429_000001_ectvs_008_incident_open_closed_status extends Migration
{
    /**
     * PostgreSQL enum changes cannot run inside a single transaction the way {@see safeUp} uses;
     * this migration overrides {@see up()} directly (Yii still records it in the migration history).
     */
    public function up()
    {
        // Add the new status value used by the application.
        $this->execute("ALTER TYPE ectvs_incident_status ADD VALUE IF NOT EXISTS 'open';");

        // Normalize existing rows to the new two-state model.
        $this->execute("UPDATE incident_report SET status = 'open' WHERE status IN ('submitted', 'pending', 'in_progress');");
        $this->execute("UPDATE incident_report SET status = 'closed' WHERE status IN ('resolved');");

        // Default new reports to open.
        $this->execute("ALTER TABLE incident_report ALTER COLUMN status SET DEFAULT 'open';");
    }

    public function down()
    {
        // no-op: enum values can't be safely removed in Postgres.
    }
}

