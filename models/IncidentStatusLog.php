<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $report_id
 * @property string|null $from_status
 * @property string $to_status
 * @property int|null $changed_by
 * @property string|null $notes
 * @property string $created_at
 */
class IncidentStatusLog extends ActiveRecord
{
    public static function tableName()
    {
        return 'incident_status_log';
    }

    public function rules()
    {
        return [
            [['report_id', 'to_status'], 'required'],
            [['report_id', 'changed_by'], 'integer'],
            [['notes'], 'string'],
            [['created_at'], 'safe'],
            [['from_status', 'to_status'], 'string', 'max' => 64],
        ];
    }

    public function getReport()
    {
        return $this->hasOne(IncidentReport::class, ['id' => 'report_id']);
    }

    public function getChanger()
    {
        return $this->hasOne(User::class, ['id' => 'changed_by']);
    }
}

