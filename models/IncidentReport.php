<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * @property int $id
 * @property string $reference_number
 * @property int $user_id
 * @property string $category
 * @property string $description
 * @property string $occurred_at
 * @property string $status
 * @property int|null $assigned_to
 * @property string $created_at
 * @property string|null $updated_at
 */
class IncidentReport extends ActiveRecord
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    // Legacy statuses kept for backwards compatibility / existing rows.
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_SUBMITTED = 'submitted'; // legacy (pre-pending)

    public static function allowedStatusesForSuperAdmin(): array
    {
        return [
            self::STATUS_OPEN,
            self::STATUS_CLOSED,
        ];
    }

    public static function normalizeStatus(string $status): string
    {
        $status = strtolower(trim($status));
        return match ($status) {
            self::STATUS_CLOSED, self::STATUS_RESOLVED => self::STATUS_CLOSED,
            self::STATUS_OPEN, self::STATUS_PENDING, self::STATUS_IN_PROGRESS, self::STATUS_SUBMITTED => self::STATUS_OPEN,
            default => $status,
        };
    }

    /**
     * Status stored on new rows when the DB enum may not yet include {@see STATUS_OPEN}
     * (always valid on baseline PostgreSQL schema from ectvs_004).
     */
    public static function defaultStatusForNewReport(): string
    {
        return self::STATUS_SUBMITTED;
    }

    /**
     * Count incidents treated as “open” for KPIs. Compares enum as text so it works
     * before migration ectvs_008 adds the literal {@see STATUS_OPEN} to the enum.
     */
    public static function countNonClosedForKpi(): int
    {
        return (int) static::find()
            ->where(new Expression("status::text NOT IN ('resolved', 'closed')"))
            ->count();
    }

    /**
     * Count incidents treated as “closed” for KPIs (resolved or closed).
     */
    public static function countClosedForKpi(): int
    {
        return (int) static::find()
            ->where(new Expression("status::text IN ('resolved', 'closed')"))
            ->count();
    }

    public function rules()
    {
        return [
            [['reference_number', 'user_id', 'category', 'description', 'occurred_at', 'status'], 'required'],
            [['user_id'], 'integer'],
            [['assigned_to'], 'integer', 'skipOnEmpty' => true],
            [['description'], 'string'],
            [['occurred_at', 'created_at', 'updated_at'], 'safe'],
            [['reference_number'], 'string', 'max' => 32],
            [['category'], 'string', 'max' => 128],
            [['status'], 'string', 'max' => 32],
        ];
    }

    public static function tableName()
    {
        return 'incident_report';
    }

    public function getReporter()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getAttachments()
    {
        return $this->hasMany(IncidentAttachment::class, ['report_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function getStatusLogs()
    {
        return $this->hasMany(IncidentStatusLog::class, ['report_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function getLatestStatusLog()
    {
        return $this->hasOne(IncidentStatusLog::class, ['report_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public static function generateReferenceNumber(): string
    {
        return 'INC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }
}
