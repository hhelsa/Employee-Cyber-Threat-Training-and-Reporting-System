<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\db\Expression;

class PasswordResetRequestForm extends Model
{
    public $email;

    public function rules()
    {
        return [
            [['email'], 'required'],
            ['email', 'trim'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'email' => 'Email address',
        ];
    }

    public function sendResetEmail(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $user = User::findOne(['email' => $this->email, 'status' => User::STATUS_ACTIVE]);
        if (!$user) {
            // Avoid leaking whether the email exists.
            return true;
        }

        $token = Yii::$app->security->generateRandomString(48);
        $user->password_reset_token = $token;
        $user->password_reset_expires_at = new Expression("CURRENT_TIMESTAMP + INTERVAL '1 hour'");
        $user->save(false, ['password_reset_token', 'password_reset_expires_at']);

        $url = Yii::$app->urlManager->createAbsoluteUrl(['/site/reset-password', 'token' => $token]);

        try {
            $sent = (bool) Yii::$app->mailer->compose()
                ->setTo($user->email)
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setSubject('Reset your ECTRTS password')
                ->setTextBody(
                    "Hello {$user->name},\n\n" .
                    "Use the link below to reset your password:\n{$url}\n\n" .
                    "This link expires in 1 hour. If you didn’t request this, you can ignore this email.\n"
                )
                ->send();
            if ($sent && Yii::$app->mailer->useFileTransport) {
                $hint = Yii::getAlias(Yii::$app->mailer->fileTransportPath ?? '@runtime/mail');
                Yii::$app->session->addFlash('info', 'Dev mail is enabled: your reset email was saved to ' . $hint . '.');
            }
            return $sent;
        } catch (\Throwable $e) {
            Yii::error('Password reset email failed: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }
}

