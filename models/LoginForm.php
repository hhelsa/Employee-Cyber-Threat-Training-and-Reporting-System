<?php

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Login form (username + password). OTP is verified on a separate screen.
 *
 * @property-read User|null $identityUser
 */
class LoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    private $_identityUser;

    public function rules()
    {
        return [
            [['username', 'password'], 'required'],
            ['username', 'trim'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function validatePassword($attribute, $params): void
    {
        if ($this->hasErrors()) {
            return;
        }
        $user = User::findByUsername($this->username);
        if (!$user) {
            $this->addError($attribute, 'Incorrect username or password.');
            return;
        }
        if ($user->status === User::STATUS_INACTIVE) {
            $this->addError($attribute, 'This account is inactive. Contact an administrator.');
            return;
        }
        if ($user->isLockedOut()) {
            $this->addError($attribute, 'This account is locked after repeated failed sign-in attempts. Contact an administrator.');
            return;
        }
        if (!$user->validatePassword($this->password)) {
            $user->registerFailedLogin();
            $this->addError($attribute, 'Incorrect username or password.');
            return;
        }
        $this->_identityUser = $user;
    }

    public function getIdentityUser(): ?User
    {
        return $this->_identityUser;
    }
}
