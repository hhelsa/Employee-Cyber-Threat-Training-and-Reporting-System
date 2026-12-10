<?php

use yii\db\Migration;

class m260424_000002_ectvs_007_incident_attachments extends Migration
{
    public function safeUp()
    {
        $this->createTable('incident_attachment', [
            'id' => $this->bigPrimaryKey(),
            'report_id' => $this->bigInteger()->notNull(),
            'stored_path' => $this->string(512)->notNull(),
            'original_name' => $this->string(255)->notNull(),
            'mime_type' => $this->string(255)->null(),
            'size_bytes' => $this->bigInteger()->null(),
            'uploaded_by' => $this->integer()->null(),
            'created_at' => $this->timestamp()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        $this->addForeignKey(
            'fk_incident_attachment_report',
            'incident_attachment',
            'report_id',
            'incident_report',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_incident_attachment_uploaded_by',
            'incident_attachment',
            'uploaded_by',
            '"user"',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->createIndex('idx_incident_attachment_report', 'incident_attachment', 'report_id');
    }

    public function safeDown()
    {
        $this->dropTable('incident_attachment');
    }
}

