<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $code
 * @property string $created_at
 */
class Department extends ActiveRecord
{
    public static function tableName()
    {
        return 'department';
    }
}
