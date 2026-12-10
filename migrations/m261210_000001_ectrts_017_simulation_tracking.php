<?php

use yii\db\Migration;

/**
 * Employee Cyber Threat Training and Reporting System
 * Migration: per-recipient tracking for phishing simulations.
 *
 * Adds to simulation_result (created by db-migrations/changes/cyber/003.sql):
 *  - token        unique, unguessable value used in the tracking and report links
 *  - sent_at      when the simulated email was delivered to the mailer
 *  - reported_at  when the employee reported the email as phishing
 * and sent_at on simulation_campaign (when the campaign was actually sent).
 */
class m261210_000001_ectrts_017_simulation_tracking extends Migration
{
    public function safeUp()
    {
        $sql = <<<SQL
            ALTER TABLE simulation_result
                ADD COLUMN IF NOT EXISTS token VARCHAR(64),
                ADD COLUMN IF NOT EXISTS sent_at TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS reported_at TIMESTAMPTZ;

            UPDATE simulation_result
               SET token = md5(random()::text || id::text || clock_timestamp()::text)
             WHERE token IS NULL;

            ALTER TABLE simulation_result ALTER COLUMN token SET NOT NULL;
            CREATE UNIQUE INDEX IF NOT EXISTS uq_sim_result_token ON simulation_result (token);

            ALTER TABLE simulation_campaign
                ADD COLUMN IF NOT EXISTS sent_at TIMESTAMPTZ;
        SQL;
        // PostgreSQL prepared statements accept one command at a time.
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $this->execute($statement);
        }
    }

    public function safeDown()
    {
        $this->execute('DROP INDEX IF EXISTS uq_sim_result_token;');
        $this->execute('ALTER TABLE simulation_result DROP COLUMN IF EXISTS token, DROP COLUMN IF EXISTS sent_at, DROP COLUMN IF EXISTS reported_at;');
        $this->execute('ALTER TABLE simulation_campaign DROP COLUMN IF EXISTS sent_at;');
    }
}
