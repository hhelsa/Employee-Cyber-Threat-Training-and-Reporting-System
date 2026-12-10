<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Training module attachment (file, video, link, text).
 *
 * @property int $id
 * @property int $module_id
 * @property string $content_type
 * @property string|null $file_path_or_url
 * @property int|null $duration_seconds
 * @property int $display_order
 * @property bool $is_primary
 * @property int|null $uploaded_by
 * @property string $created_at
 * @property string|null $original_name
 * @property string|null $mime_type
 * @property int|null $size_bytes
 */
class TrainingContentAsset extends ActiveRecord
{
    public const TYPE_FILE = 'file';

    public static function tableName()
    {
        return 'training_content_asset';
    }

    public function rules()
    {
        return [
            [['module_id', 'content_type'], 'required'],
            [['module_id', 'duration_seconds', 'display_order', 'uploaded_by', 'size_bytes'], 'integer'],
            [['is_primary'], 'boolean'],
            [['file_path_or_url'], 'string', 'max' => 2048],
            [['original_name'], 'string', 'max' => 512],
            [['mime_type'], 'string', 'max' => 255],
            [['created_at'], 'safe'],
        ];
    }

    public function getModule()
    {
        return $this->hasOne(TrainingModule::class, ['id' => 'module_id']);
    }

    public function isImage(): bool
    {
        $m = strtolower((string) $this->mime_type);
        return strpos($m, 'image/') === 0;
    }

    public function isPdf(): bool
    {
        $name = strtolower((string) $this->original_name);
        return strtolower((string) $this->mime_type) === 'application/pdf'
            || ($name !== '' && substr($name, -4) === '.pdf');
    }
}
