<?php
namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Employee Cyber Threat Training and Reporting System
 * Model: ThreatUpdate
 *
 * @property int $id
 * @property string $title
 * @property string $description
 * @property int|null $department_id
 * @property int|null $training_module_id
 * @property int|null $created_by
 * @property string $created_at
 * @property string $status  draft|published|archived
 */
class ThreatUpdate extends ActiveRecord
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public static function tableName(): string
    {
        return 'threat_update';
    }

    public function rules(): array
    {
        return [
            [['title', 'description'], 'required'],
            [['title'], 'string', 'max' => 512],
            [['description'], 'string'],
            [['department_id', 'training_module_id', 'created_by'], 'integer'],
            [['status'], 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED]],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'title'              => 'Threat Title',
            'description'        => 'Description / Details',
            'department_id'      => 'Target Department (blank = all)',
            'training_module_id' => 'Linked Training Module',
            'status'             => 'Status',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT     => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_ARCHIVED  => 'Archived',
        ];
    }

    public function getStatusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function getDepartment()
    {
        return $this->hasOne(Department::class, ['id' => 'department_id']);
    }

    public function getTrainingModule()
    {
        return $this->hasOne(TrainingModule::class, ['id' => 'training_module_id']);
    }

    public function getCreator()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Published updates visible to a given user (their dept or all-dept updates).
     */
    public static function visibleForUser(User $user): array
    {
        return static::find()
            ->where(['status' => self::STATUS_PUBLISHED])
            ->andWhere('(department_id IS NULL OR department_id = :dept)', [':dept' => $user->department_id ?? 0])
            ->with('trainingModule')
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
    }

    /**
     * Send email notifications to affected employees when a threat update is published.
     */
    public function notifyAffectedEmployees(): int
    {
        $query = User::find()->where(['status' => User::STATUS_ACTIVE]);
        if ($this->department_id) {
            $query->andWhere(['department_id' => $this->department_id]);
        }
        $sent = 0;
        foreach ($query->each() as $user) {
            $result = Yii::$app->mailer->compose()
                ->setTo($user->email)
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setSubject('⚠ New Cyber Threat Alert: ' . $this->title)
                ->setHtmlBody(
                    '<p>Dear ' . htmlspecialchars($user->name) . ',</p>'
                    . '<p>A new cyber threat update has been published:</p>'
                    . '<h3>' . htmlspecialchars($this->title) . '</h3>'
                    . '<p>' . nl2br(htmlspecialchars($this->description)) . '</p>'
                    . ($this->trainingModule
                        ? '<p><strong>Recommended training:</strong> ' . htmlspecialchars($this->trainingModule->title) . '</p>'
                        : '')
                    . '<p><a href="' . Yii::$app->urlManager->createAbsoluteUrl(['/threat-update/view', 'id' => $this->id]) . '">View Full Alert &rarr;</a></p>'
                    . '<p style="color:#666;font-size:0.85em">This message was sent by the Employee Cyber Threat Training and Reporting System.</p>'
                )
                ->send();
            if ($result) {
                $sent++;
            }
        }
        return $sent;
    }
}
