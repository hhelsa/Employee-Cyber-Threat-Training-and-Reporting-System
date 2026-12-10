<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $enrolment_id
 * @property array $answers
 * @property string $score_percent
 * @property bool $passed
 * @property string $created_at
 */
class QuizAttempt extends ActiveRecord
{
    public static function tableName()
    {
        return 'quiz_attempt';
    }

    public function rules()
    {
        return [
            [['enrolment_id', 'answers', 'score_percent'], 'required'],
            [['enrolment_id'], 'integer'],
            [['answers'], 'safe'],
            [['score_percent'], 'number', 'min' => 0, 'max' => 100],
            [['passed'], 'boolean'],
            [['created_at'], 'safe'],
        ];
    }

    public function getEnrolment()
    {
        return $this->hasOne(TrainingEnrolment::class, ['id' => 'enrolment_id']);
    }
}

