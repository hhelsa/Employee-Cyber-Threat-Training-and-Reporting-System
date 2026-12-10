<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Employee Cyber Threat Training and Reporting System
 * Model: SimulationResult — one recipient of one phishing simulation campaign.
 *
 * @property int $id
 * @property int $campaign_id
 * @property int $user_id
 * @property string $token
 * @property bool $clicked
 * @property string|null $clicked_at
 * @property bool $self_reported
 * @property string|null $reported_at
 * @property string|null $sent_at
 * @property string $created_at
 *
 * @property SimulationCampaign $campaign
 * @property User $user
 */
class SimulationResult extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'simulation_result';
    }

    public static function generateToken(): string
    {
        return Yii::$app->security->generateRandomString(40);
    }

    public static function findByToken(string $token): ?self
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 64) {
            return null;
        }
        return static::find()->where(['token' => $token])->with(['campaign', 'user'])->one();
    }

    public function getCampaign()
    {
        return $this->hasOne(SimulationCampaign::class, ['id' => 'campaign_id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /** Record a click on the tracking link (first click time is kept). */
    public function recordClick(): void
    {
        if (!$this->clicked) {
            $this->updateAttributes([
                'clicked' => true,
                'clicked_at' => new Expression('CURRENT_TIMESTAMP'),
            ]);
        }
    }

    /** Record that the employee reported the email as phishing. */
    public function recordReport(): void
    {
        if (!$this->self_reported) {
            $this->updateAttributes([
                'self_reported' => true,
                'reported_at' => new Expression('CURRENT_TIMESTAMP'),
            ]);
        }
    }

    /** Human-readable outcome for tables. */
    public function getOutcome(): string
    {
        if ($this->clicked && $this->self_reported) {
            return 'Clicked, then reported';
        }
        if ($this->clicked) {
            return 'Clicked link';
        }
        if ($this->self_reported) {
            return 'Reported';
        }
        return $this->sent_at ? 'No action' : 'Not sent';
    }

    public function getOutcomeBadge(): string
    {
        if ($this->clicked) {
            return $this->self_reported ? 'text-bg-warning' : 'text-bg-danger';
        }
        if ($this->self_reported) {
            return 'text-bg-success';
        }
        return 'text-bg-light border';
    }
}
