<?php

namespace app\models;

use Yii;
use yii\base\Model;

class ResetPasswordForm extends Model
{
    public $password;
    public $passwordConfirm;

    private string $token;
    private ?User $user = null;

    public function __construct(string $token, $config = [])
    {
        $this->token = $token;
        parent::__construct($config);
    }

    public function rules()
    {
        return [
            [['password', 'passwordConfirm'], 'required'],
            ['password', 'string', 'min' => 8],
            ['passwordConfirm', 'compare', 'compareAttribute' => 'password'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'password' => 'New password',
            'passwordConfirm' => 'Confirm new password',
        ];
    }

    public function isTokenValid(): bool
    {
        if ($this->token === '') {
            return false;
        }
        $u = User::findOne(['password_reset_token' => $this->token, 'status' => User::STATUS_ACTIVE]);
        if (!$u) {
            return false;
        }
        if (!$u->password_reset_expires_at) {
            return false;
        }
        $expires = strtotime((string) $u->password_reset_expires_at);
        if ($expires === false || $expires < time()) {
            return false;
        }
        $this->user = $u;
        return true;
    }

    public function resetPassword(): bool
    {
        if (!$this->isTokenValid()) {
            $this->addError('password', 'Reset link is invalid or has expired.');
            return false;
        }
        if (!$this->validate()) {
            return false;
        }
        $this->user->setPassword($this->password);
        $this->user->password_reset_token = null;
        $this->user->password_reset_expires_at = null;
        $this->user->save(false, ['password_hash', 'password_reset_token', 'password_reset_expires_at']);
        return true;
    }
}

