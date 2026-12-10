<?php

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Logged-in user: update name fields and email.
 */
class ProfileForm extends Model
{
    public $firstname;
    public $lastname;
    public $email;

    private User $_user;

    public function __construct(User $user, $config = [])
    {
        $this->_user = $user;
        parent::__construct($config);
        $this->firstname = (string) ($user->firstname ?? '');
        $this->lastname = (string) ($user->lastname ?? '');
        $this->email = (string) $user->email;
    }

    public function rules()
    {
        return [
            [['email'], 'required'],
            ['email', 'trim'],
            ['email', 'email'],
            [
                'email',
                'unique',
                'targetClass' => User::class,
                'targetAttribute' => 'email',
                'filter' => function ($query) {
                    $query->andWhere(['!=', 'id', $this->_user->id]);
                },
            ],
            [['firstname', 'lastname'], 'trim'],
            [['firstname', 'lastname'], 'string', 'max' => 128],
        ];
    }

    public function attributeLabels()
    {
        return [
            'firstname' => 'First name',
            'lastname' => 'Last name',
            'email' => 'Email',
        ];
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $this->_user->firstname = $this->firstname !== '' ? $this->firstname : null;
        $this->_user->lastname = $this->lastname !== '' ? $this->lastname : null;
        $this->_user->email = $this->email;
        if (!$this->_user->save(false, ['firstname', 'lastname', 'email', 'name'])) {
            return false;
        }
        Yii::$app->user->switchIdentity(User::findIdentity((int) $this->_user->id));
        return true;
    }
}
