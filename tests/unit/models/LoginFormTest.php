<?php

namespace tests\unit\models;

use app\models\LoginForm;

class LoginFormTest extends \Codeception\Test\Unit
{
    protected function _after()
    {
        \Yii::$app->user->logout();
    }

    public function testValidateNoSuchUser()
    {
        try {
            $model = new LoginForm([
                'username' => 'not_existing_username',
                'password' => 'not_existing_password',
            ]);

            verify($model->validate())->false();
            verify($model->getIdentityUser())->empty();
            verify(\Yii::$app->user->isGuest)->true();
        } catch (\yii\db\Exception $e) {
            $this->markTestSkipped('Database not available: ' . $e->getMessage());
        }
    }

    public function testValidateWrongPassword()
    {
        try {
            $model = new LoginForm([
                'username' => 'demo',
                'password' => 'wrong_password',
            ]);

            verify($model->validate())->false();
            verify($model->errors)->arrayHasKey('password');
        } catch (\yii\db\Exception $e) {
            $this->markTestSkipped('Database not available: ' . $e->getMessage());
        }
    }

    public function testValidateRequiresFields()
    {
        $model = new LoginForm([]);
        verify($model->validate())->false();
    }
}
