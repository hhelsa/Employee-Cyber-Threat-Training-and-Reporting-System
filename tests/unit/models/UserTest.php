<?php

namespace tests\unit\models;

use app\models\User;

class UserTest extends \Codeception\Test\Unit
{
    public function testFindUserByUsernameMissing()
    {
        try {
            verify(User::findByUsername('definitely-not-a-user-' . bin2hex(random_bytes(4))))->empty();
        } catch (\yii\db\Exception $e) {
            $this->markTestSkipped('Database not available: ' . $e->getMessage());
        }
    }

    public function testFindIdentityByAccessTokenUnsupported()
    {
        verify(User::findIdentityByAccessToken('any-token'))->empty();
    }

    public function testFindIdentityMissing()
    {
        try {
            verify(User::findIdentity(999999999))->empty();
        } catch (\yii\db\Exception $e) {
            $this->markTestSkipped('Database not available: ' . $e->getMessage());
        }
    }
}
