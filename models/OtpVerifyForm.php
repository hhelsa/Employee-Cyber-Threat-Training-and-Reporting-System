<?php

namespace app\models;

use app\components\OtpHelper;
use Yii;
use yii\base\Model;

class OtpVerifyForm extends Model
{
    public $code;

    public function rules()
    {
        return [
            ['code', 'required'],
            ['code', 'trim'],
            ['code', 'match', 'pattern' => '/^\d{6}$/', 'message' => 'Enter the 6-digit code from your email.'],
            ['code', 'validateCode'],
        ];
    }

    public function validateCode($attribute, $params): void
    {
        if ($this->hasErrors()) {
            return;
        }
        $uid = (int) Yii::$app->session->get('pendingOtpUserId');
        if ($uid < 1) {
            $this->addError($attribute, 'Your sign-in session expired. Please start again from the login page.');
            return;
        }

        $hash = OtpHelper::hashForUser($this->code, $uid);

        $exists = Yii::$app->db->createCommand(
            <<<SQL
            SELECT 1 FROM login_otp
            WHERE user_id = :uid
              AND code_hash = :hash
              AND purpose::text = 'login'
              AND expires_at > CURRENT_TIMESTAMP
              AND consumed_at IS NULL
            LIMIT 1
            SQL
        )->bindValues([
            ':uid' => $uid,
            ':hash' => $hash,
        ])->queryScalar();

        if (!$exists) {
            $this->addError($attribute, 'Invalid or expired code. Request a new code from the login page.');
        }
    }

    public function consumeOtp(): void
    {
        $uid = (int) Yii::$app->session->get('pendingOtpUserId');
        if ($uid < 1) {
            return;
        }
        $hash = OtpHelper::hashForUser($this->code, $uid);
        Yii::$app->db->createCommand(
            <<<SQL
            UPDATE login_otp
            SET consumed_at = CURRENT_TIMESTAMP
            WHERE user_id = :uid
              AND code_hash = :hash
              AND purpose::text = 'login'
              AND consumed_at IS NULL
            SQL
        )->bindValues([
            ':uid' => $uid,
            ':hash' => $hash,
        ])->execute();
    }
}
