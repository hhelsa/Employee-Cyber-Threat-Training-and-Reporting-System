<?php

use yii\db\Migration;

/**
 * Friendly names and MIME for uploaded training files (training_content_asset).
 */
class m260502_000001_ectvs_010_training_asset_file_meta extends Migration
{
    public function safeUp()
    {
        $this->addColumn('training_content_asset', 'original_name', $this->string(512)->null());
        $this->addColumn('training_content_asset', 'mime_type', $this->string(255)->null());
        $this->addColumn('training_content_asset', 'size_bytes', $this->bigInteger()->null());
    }

    public function safeDown()
    {
        $this->dropColumn('training_content_asset', 'size_bytes');
        $this->dropColumn('training_content_asset', 'mime_type');
        $this->dropColumn('training_content_asset', 'original_name');
    }
}
