<?php
namespace app\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Employee Cyber Threat Training and Reporting System
 * Model: Certificate
 *
 * @property int $id
 * @property int $user_id
 * @property int $module_id
 * @property string $certificate_code
 * @property string $issue_date
 * @property string $status  active|revoked
 * @property string|null $revoked_at
 * @property int|null $revoked_by
 * @property string $created_at
 */
class Certificate extends ActiveRecord
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';

    public static function tableName(): string
    {
        return 'certificate';
    }

    public function rules(): array
    {
        return [
            [['user_id', 'module_id'], 'required'],
            [['user_id', 'module_id', 'revoked_by'], 'integer'],
            [['certificate_code'], 'string', 'max' => 64],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_REVOKED]],
            [['issue_date', 'revoked_at'], 'safe'],
        ];
    }

    /**
     * Generate a certificate for an employee who passed a module quiz.
     * Skips silently if a cert already exists for this user+module pair.
     */
    public static function generate(int $userId, int $moduleId): ?self
    {
        // Idempotent — skip if already issued
        $existing = static::findOne(['user_id' => $userId, 'module_id' => $moduleId]);
        if ($existing) {
            return $existing;
        }

        $cert = new self();
        $cert->user_id = $userId;
        $cert->module_id = $moduleId;
        $cert->certificate_code = strtoupper(Yii::$app->security->generateRandomString(16));
        $cert->issue_date = date('Y-m-d');
        $cert->status = self::STATUS_ACTIVE;

        if (!$cert->save(false)) {
            Yii::error('Failed to save certificate for user ' . $userId . ' module ' . $moduleId, 'certificate');
            return null;
        }

        // Award points for certificate (100 pts)
        $award = new UserAward();
        $award->user_id = $userId;
        $award->title = 'Certificate Earned';
        $award->points = 100;
        $award->save(false);

        return $cert;
    }

    public function revoke(int $revokedBy): bool
    {
        $this->status = self::STATUS_REVOKED;
        $this->revoked_at = date('Y-m-d H:i:s');
        $this->revoked_by = $revokedBy;
        return $this->save(false);
    }

    public function getIsActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getModule()
    {
        return $this->hasOne(TrainingModule::class, ['id' => 'module_id']);
    }

    public function getRevoker()
    {
        return $this->hasOne(User::class, ['id' => 'revoked_by']);
    }

    /**
     * Find all active certificates for a user, with module eager-loaded.
     */
    public static function findActiveForUser(int $userId): array
    {
        return static::find()
            ->where(['user_id' => $userId, 'status' => self::STATUS_ACTIVE])
            ->with('module')
            ->orderBy(['issue_date' => SORT_DESC])
            ->all();
    }
}
