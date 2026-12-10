<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\web\IdentityInterface;

/**
 * @property int $id
 * @property string|null $firstname
 * @property string|null $lastname
 * @property string $username
 * @property string $email
 * @property string $name
 * @property string $password_hash
 * @property int|null $department_id
 * @property string $role
 * @property string $status
 * @property int $failed_login_attempts
 * @property string|null $locked_until
 * @property string|null $last_login_at
 * @property string $created_at
 * @property string|null $password_reset_token
 * @property string|null $password_reset_expires_at
 * @property string|null $auth_key
 */
class User extends ActiveRecord implements IdentityInterface
{
    public const ROLE_STAFF = 'employee';
    public const ROLE_DEPARTMENT_HEAD = 'department_head';
    public const ROLE_IT_ADMIN = 'it_admin';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_LOCKED = 'locked';

    public const MAX_LOGIN_ATTEMPTS = 5;

    public static function tableName()
    {
        return '"user"';
    }

    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    public static function findByUsername(string $username): ?self
    {
        return static::findOne(['username' => $username]);
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey(): string
    {
        return $this->auth_key ?? '';
    }

    public function validateAuthKey($authKey): bool
    {
        return $this->getAuthKey() === $authKey;
    }

    public function validatePassword(string $password): bool
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function setPassword(string $password): void
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public function generateAuthKey(): void
    {
        $this->auth_key = Yii::$app->security->generateRandomString(32);
    }

    public function isLockedOut(): bool
    {
        if ($this->status === self::STATUS_LOCKED) {
            return true;
        }
        if ($this->locked_until !== null) {
            $until = strtotime($this->locked_until);
            if ($until !== false && $until > time()) {
                return true;
            }
        }
        return false;
    }

    public function registerFailedLogin(): void
    {
        $this->failed_login_attempts = (int) $this->failed_login_attempts + 1;
        if ($this->failed_login_attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $this->status = self::STATUS_LOCKED;
        }
        $this->updateAttributes(['failed_login_attempts', 'status']);
    }

    public function resetFailedLogins(): void
    {
        $this->failed_login_attempts = 0;
        if ($this->status === self::STATUS_LOCKED) {
            $this->status = self::STATUS_ACTIVE;
        }
        $this->locked_until = null;
        $this->updateAttributes(['failed_login_attempts', 'status', 'locked_until']);
    }

    public function touchLastLogin(): void
    {
        $this->updateAttributes(['last_login_at' => new Expression('CURRENT_TIMESTAMP')]);
    }

    public function getDepartment()
    {
        return $this->hasOne(Department::class, ['id' => 'department_id']);
    }

    public function isEmployee(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isDepartmentHead(): bool
    {
        return $this->role === self::ROLE_DEPARTMENT_HEAD;
    }

    public function isItAdmin(): bool
    {
        return $this->role === self::ROLE_IT_ADMIN;
    }

    /** IT Administrator — full content & incident management */
    public function isItStaff(): bool
    {
        return $this->isItAdmin();
    }

    /** Administrative dashboard (training metrics, incidents overview) */
    public function canSeeAdminDashboard(): bool
    {
        // Admin KPIs are intended for IT admins only.
        return $this->isItAdmin();
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ($this->auth_key === null || $this->auth_key === '') {
            $this->generateAuthKey();
        }

        $first = trim((string) ($this->firstname ?? ''));
        $last = trim((string) ($this->lastname ?? ''));
        $full = trim($first . ' ' . $last);
        if ($full !== '') {
            $this->name = $full;
        }

        return true;
    }

    public static function roleLabel(string $role): string
    {
        $map = [
            self::ROLE_STAFF => 'Staff',
            self::ROLE_DEPARTMENT_HEAD => 'Department Head',
            self::ROLE_IT_ADMIN => 'IT Admin',
        ];
        return $map[$role] ?? $role;
    }
}
