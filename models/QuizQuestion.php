<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $module_id
 * @property string $question_text
 * @property array $options
 * @property string $answer
 * @property string|null $explanation
 * @property int $display_order
 */
class QuizQuestion extends ActiveRecord
{
    public static function tableName()
    {
        return 'quiz_question';
    }

    public function rules()
    {
        return [
            [['module_id', 'question_text', 'options', 'answer', 'explanation'], 'required'],
            [['module_id', 'display_order'], 'integer'],
            [['question_text'], 'string'],
            [['explanation'], 'string', 'min' => 3],
            [['answer'], 'string', 'max' => 512],
            [['options'], 'safe'],
        ];
    }

    public function getModule()
    {
        return $this->hasOne(TrainingModule::class, ['id' => 'module_id']);
    }
}

