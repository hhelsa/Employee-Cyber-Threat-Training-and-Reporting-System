<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property int $module_id
 * @property string $status
 * @property string $assigned_at
 * @property string|null $due_at
 * @property string|null $completed_at
 * @property string|null $score
 * @property int $attempts
 */
class TrainingEnrolment extends ActiveRecord
{
    public static function tableName()
    {
        return 'training_enrolment';
    }

    public function getModule()
    {
        return $this->hasOne(TrainingModule::class, ['id' => 'module_id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
