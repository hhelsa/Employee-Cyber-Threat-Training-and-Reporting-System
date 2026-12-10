<?php

use yii\db\Migration;

/**
 * Make quiz explanations non-empty for existing rows (app now requires explanation on every question).
 */
class m260502_000002_ectvs_011_quiz_explanation_not_null extends Migration
{
    public function safeUp()
    {
        $this->execute("UPDATE quiz_question SET explanation = 'Review the module materials and try again.' WHERE explanation IS NULL OR trim(explanation) = ''");
    }

    public function safeDown()
    {
        return true;
    }
}
