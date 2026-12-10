<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $module_id
 * @property string $title
 * @property int $points
 * @property string $awarded_at
 */
class UserAward extends ActiveRecord
{
    public static function tableName()
    {
        return 'user_award';
    }

    public function rules()
    {
        return [
            [['user_id', 'title'], 'required'],
            [['user_id', 'module_id', 'points'], 'integer'],
            [['awarded_at'], 'safe'],
            [['title'], 'string', 'max' => 255],
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getModule()
    {
        return $this->hasOne(TrainingModule::class, ['id' => 'module_id']);
    }
}

