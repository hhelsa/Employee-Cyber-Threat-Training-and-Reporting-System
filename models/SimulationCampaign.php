<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Employee Cyber Threat Training and Reporting System
 * Model: SimulationCampaign — a phishing simulation sent to one or more departments.
 *
 * @property int $id
 * @property string $name
 * @property string $template   key of {@see templates()}
 * @property string $send_at
 * @property string $status     scheduled|sending|completed|cancelled
 * @property int|null $created_by
 * @property string $created_at
 * @property string|null $sent_at
 *
 * @property Department[] $departments
 * @property SimulationResult[] $results
 * @property User|null $creator
 */
class SimulationCampaign extends ActiveRecord
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_SENDING = 'sending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /** @var int[] form field: target department ids */
    public $departmentIds = [];

    public static function tableName(): string
    {
        return 'simulation_campaign';
    }

    public function rules(): array
    {
        return [
            [['name', 'template', 'send_at'], 'required'],
            ['name', 'string', 'max' => 255],
            ['template', 'in', 'range' => array_keys(self::templates())],
            ['send_at', 'datetime', 'format' => 'php:Y-m-d\TH:i', 'on' => 'form'],
            ['departmentIds', 'required', 'message' => 'Select at least one target department.'],
            ['departmentIds', 'each', 'rule' => ['integer']],
            ['departmentIds', 'each', 'rule' => ['exist', 'targetClass' => Department::class, 'targetAttribute' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Campaign name',
            'template' => 'Email template',
            'send_at' => 'Send time',
            'departmentIds' => 'Target departments',
        ];
    }

    /**
     * Built-in simulated phishing emails. Each one carries the red flags explained on the
     * click (track) page. Placeholders: {name}, {link}.
     *
     * @return array<string, array{label:string, sender_name:string, sender_email:string, subject:string, body:string}>
     */
    public static function templates(): array
    {
        return [
            'momo_pin_reset' => [
                'label' => 'MoMo PIN reset required (credential harvesting)',
                'sender_name' => 'MoMo Security Team',
                'sender_email' => 'security@mtn-momo-verify.example',
                'subject' => 'URGENT: Your MoMo agent PIN expires in 24 hours',
                'body' => "Dear {name},\n\nOur records show your Mobile Money back-office PIN has not been re-verified this quarter. "
                    . "To avoid suspension of your account within 24 hours, confirm your PIN now:\n\n{link}\n\n"
                    . "Failure to verify will result in your transactions being blocked.\n\nMoMo Security Team",
            ],
            'it_password_expiry' => [
                'label' => 'IT password expiry notice',
                'sender_name' => 'IT Service Desk',
                'sender_email' => 'servicedesk@it-helpdesk-portal.example',
                'subject' => 'Action required: your network password expires today',
                'body' => "Hello {name},\n\nYour network password expires today. Keep your current password by signing in through the "
                    . "secure portal below:\n\n{link}\n\nIf you do not act, you will lose access to email and shared drives.\n\nIT Service Desk",
            ],
            'hr_bonus_letter' => [
                'label' => 'HR end-of-year bonus letter (malicious attachment lure)',
                'sender_name' => 'Human Resources',
                'sender_email' => 'hr-payroll@staff-benefits.example',
                'subject' => 'Your 2026 performance bonus letter is ready',
                'body' => "Dear {name},\n\nCongratulations! Your end-of-year performance bonus has been approved. "
                    . "Download your confidential bonus letter here before Friday:\n\n{link}\n\nHR & Payroll",
            ],
            'ceo_urgent_payment' => [
                'label' => 'CEO urgent float transfer (whaling / BEC)',
                'sender_name' => 'Chief Executive Officer',
                'sender_email' => 'ceo.office@mtn-executive-mail.example',
                'subject' => 'Confidential - need this done before 3pm',
                'body' => "{name},\n\nI am in a board meeting and cannot take calls. I need you to process an urgent float top-up for a "
                    . "strategic partner today. Review the payment instruction here and confirm once done:\n\n{link}\n\n"
                    . "Keep this confidential until the deal is announced.\n\nSent from my phone",
            ],
        ];
    }

    public static function templateOptions(): array
    {
        return array_map(static fn($t) => $t['label'], self::templates());
    }

    public function getTemplateDef(): array
    {
        $all = self::templates();
        return $all[$this->template] ?? reset($all);
    }

    public static function statusBadge(string $status): string
    {
        return [
            self::STATUS_SCHEDULED => 'text-bg-secondary',
            self::STATUS_SENDING => 'text-bg-warning',
            self::STATUS_COMPLETED => 'text-bg-success',
            self::STATUS_CANCELLED => 'text-bg-light border',
        ][$status] ?? 'text-bg-secondary';
    }

    public function getDepartments()
    {
        return $this->hasMany(Department::class, ['id' => 'department_id'])
            ->viaTable('simulation_campaign_department', ['campaign_id' => 'id']);
    }

    public function getResults()
    {
        return $this->hasMany(SimulationResult::class, ['campaign_id' => 'id']);
    }

    public function getCreator()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function afterFind()
    {
        parent::afterFind();
        $this->departmentIds = (new \yii\db\Query())
            ->select('department_id')
            ->from('simulation_campaign_department')
            ->where(['campaign_id' => $this->id])
            ->column();
    }

    /**
     * Save the campaign and its target departments in one transaction.
     */
    public function saveWithDepartments(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $tx = static::getDb()->beginTransaction();
        try {
            if ($this->send_at && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $this->send_at)) {
                $this->send_at = str_replace('T', ' ', $this->send_at) . ':00';
            }
            $this->save(false);
            $db = static::getDb();
            $db->createCommand()->delete('simulation_campaign_department', ['campaign_id' => $this->id])->execute();
            foreach (array_unique(array_map('intval', (array) $this->departmentIds)) as $deptId) {
                $db->createCommand()->insert('simulation_campaign_department', [
                    'campaign_id' => $this->id,
                    'department_id' => $deptId,
                ])->execute();
            }
            $tx->commit();
            return true;
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }

    /**
     * Employees and department heads in the target departments. IT admins run the
     * campaigns, so they are not targeted.
     *
     * @return User[]
     */
    public function findRecipients(): array
    {
        return User::find()
            ->where(['status' => User::STATUS_ACTIVE, 'department_id' => $this->departmentIds ?: [0]])
            ->andWhere(['!=', 'role', User::ROLE_IT_ADMIN])
            ->orderBy(['name' => SORT_ASC])
            ->all();
    }

    /**
     * Send the simulated phishing email to every recipient who has not received it yet.
     *
     * @return int number of emails handed to the mailer
     */
    public function send(): int
    {
        if (in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true)) {
            return 0;
        }
        $this->status = self::STATUS_SENDING;
        $this->save(false, ['status']);

        $tpl = $this->getTemplateDef();
        $sent = 0;
        foreach ($this->findRecipients() as $user) {
            $result = SimulationResult::findOne(['campaign_id' => $this->id, 'user_id' => $user->id]);
            if ($result === null) {
                $result = new SimulationResult();
                $result->campaign_id = $this->id;
                $result->user_id = $user->id;
                $result->token = SimulationResult::generateToken();
                $result->save(false);
            }
            if ($result->sent_at !== null) {
                continue;
            }

            $trackUrl = Yii::$app->urlManager->createAbsoluteUrl(['/email-simulation/track', 't' => $result->token]);
            $reportUrl = Yii::$app->urlManager->createAbsoluteUrl(['/email-simulation/report', 't' => $result->token]);
            $body = strtr($tpl['body'], ['{name}' => $user->name, '{link}' => $trackUrl]);

            $ok = Yii::$app->mailer->compose('simulation-phish', [
                    'body' => $body,
                    'trackUrl' => $trackUrl,
                    'reportUrl' => $reportUrl,
                    'tpl' => $tpl,
                ])
                ->setTo($user->email)
                ->setFrom([$tpl['sender_email'] => $tpl['sender_name']])
                ->setSubject($tpl['subject'])
                ->send();

            if ($ok) {
                $result->updateAttributes(['sent_at' => new Expression('CURRENT_TIMESTAMP')]);
                $sent++;
            }
        }

        $this->status = self::STATUS_COMPLETED;
        $this->sent_at = new Expression('CURRENT_TIMESTAMP');
        $this->save(false, ['status', 'sent_at']);
        return $sent;
    }

    /**
     * Aggregate figures for one campaign (or all campaigns when $campaignId is null).
     *
     * @return array{sent:int, clicked:int, reported:int, click_rate:float, report_rate:float}
     */
    public static function stats(?int $campaignId = null): array
    {
        $q = (new \yii\db\Query())
            ->from('simulation_result')
            ->select([
                'sent' => 'COUNT(*) FILTER (WHERE sent_at IS NOT NULL)',
                'clicked' => 'COUNT(*) FILTER (WHERE clicked)',
                'reported' => 'COUNT(*) FILTER (WHERE self_reported)',
            ]);
        if ($campaignId !== null) {
            $q->where(['campaign_id' => $campaignId]);
        }
        $row = $q->one() ?: ['sent' => 0, 'clicked' => 0, 'reported' => 0];
        $sent = (int) $row['sent'];
        return [
            'sent' => $sent,
            'clicked' => (int) $row['clicked'],
            'reported' => (int) $row['reported'],
            'click_rate' => $sent > 0 ? round(((int) $row['clicked'] / $sent) * 100, 1) : 0.0,
            'report_rate' => $sent > 0 ? round(((int) $row['reported'] / $sent) * 100, 1) : 0.0,
        ];
    }

    /**
     * Per-department breakdown for this campaign.
     *
     * @return array<int, array{department:string, sent:int, clicked:int, reported:int, click_rate:float}>
     */
    public function departmentStats(): array
    {
        $rows = (new \yii\db\Query())
            ->from(['r' => 'simulation_result'])
            ->innerJoin(['u' => User::tableName()], 'u.id = r.user_id')
            ->leftJoin(['d' => 'department'], 'd.id = u.department_id')
            ->where(['r.campaign_id' => $this->id])
            ->select([
                'department' => "COALESCE(d.name, 'No department')",
                'sent' => 'COUNT(*) FILTER (WHERE r.sent_at IS NOT NULL)',
                'clicked' => 'COUNT(*) FILTER (WHERE r.clicked)',
                'reported' => 'COUNT(*) FILTER (WHERE r.self_reported)',
            ])
            ->groupBy(['d.name'])
            ->orderBy(['department' => SORT_ASC])
            ->all();

        return array_map(static function ($r) {
            $sent = (int) $r['sent'];
            return [
                'department' => $r['department'],
                'sent' => $sent,
                'clicked' => (int) $r['clicked'],
                'reported' => (int) $r['reported'],
                'click_rate' => $sent > 0 ? round(((int) $r['clicked'] / $sent) * 100, 1) : 0.0,
            ];
        }, $rows);
    }
}
