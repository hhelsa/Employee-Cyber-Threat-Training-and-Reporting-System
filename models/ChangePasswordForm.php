<?php

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Logged-in user: set a new password after confirming the current one.
 */
class ChangePasswordForm extends Model
{
    public $current_password;
    public $password;
    public $passwordConfirm;

    private User $_user;

    public function __construct(User $user, $config = [])
    {
        $this->_user = $user;
        parent::__construct($config);
    }

    public function rules()
    {
        return [
            [['current_password', 'password', 'passwordConfirm'], 'required'],
            ['password', 'string', 'min' => 8],
            ['passwordConfirm', 'compare', 'compareAttribute' => 'password'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'current_password' => 'Current password',
            'password' => 'New password',
            'passwordConfirm' => 'Confirm new password',
        ];
    }

    public function changePassword(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        if (!$this->_user->validatePassword($this->current_password)) {
            $this->addError('current_password', 'Current password is incorrect.');
            return false;
        }
        $this->_user->setPassword($this->password);
        $this->_user->generateAuthKey();
        if (!$this->_user->save(false, ['password_hash', 'auth_key'])) {
            return false;
        }
        $fresh = User::findIdentity((int) $this->_user->id);
        if ($fresh) {
            Yii::$app->user->switchIdentity($fresh);
        }
        return true;
    }
}
