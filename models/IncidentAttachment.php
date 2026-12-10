<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $report_id
 * @property string $stored_path
 * @property string $original_name
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property int|null $uploaded_by
 * @property string $created_at
 */
class IncidentAttachment extends ActiveRecord
{
    public static function tableName()
    {
        return 'incident_attachment';
    }

    public function rules()
    {
        return [
            [['report_id', 'stored_path', 'original_name'], 'required'],
            [['report_id', 'size_bytes', 'uploaded_by'], 'integer'],
            [['created_at'], 'safe'],
            [['stored_path'], 'string', 'max' => 512],
            [['original_name'], 'string', 'max' => 255],
            [['mime_type'], 'string', 'max' => 255],
        ];
    }

    public function getReport()
    {
        return $this->hasOne(IncidentReport::class, ['id' => 'report_id']);
    }
}

