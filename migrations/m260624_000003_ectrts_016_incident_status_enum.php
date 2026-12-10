<?php
use yii\db\Migration;

/**
 * Employee Cyber Threat Training and Reporting System
 * Migration: Extend ectvs_incident_status enum to include 5-stage workflow
 * (Change Request #7 — Incident Reporting Improvements)
 *
 * NOTE: PostgreSQL ENUM values can only be added, not removed.
 * Existing rows with 'submitted', 'under_review', 'in_progress' are already valid.
 * The new values 'investigating' is added for the full 5-stage flow.
 */
class m260624_000003_ectrts_016_incident_status_enum extends Migration
{
    public function up()
    {
        $this->execute(<<<SQL
            -- Add 'investigating' if not already present (PostgreSQL 9.1+ supports IF NOT EXISTS)
            DO $$ BEGIN
                ALTER TYPE ectvs_incident_status ADD VALUE IF NOT EXISTS 'investigating';
            EXCEPTION WHEN duplicate_object THEN NULL;
            END $$;
        SQL);
    }

    public function down()
    {
        // PostgreSQL does not support removing enum values.
        // To fully revert, the enum type and all tables using it would need to be recreated.
        Yii::warning('Cannot remove enum value in PostgreSQL. Down migration is a no-op.', __CLASS__);
    }
}
