<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\components\OtpHelper;
use app\models\LoginForm;
use app\models\ContactForm;
use app\models\OtpVerifyForm;
use app\models\PasswordResetRequestForm;
use app\models\ResetPasswordForm;
use app\models\User;
use yii\db\Expression;

class SiteController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'verify-otp', 'request-password-reset', 'reset-password'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'actions' => ['verify-otp', 'request-password-reset', 'reset-password'],
                        'allow' => true,
                        'roles' => ['?', '@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    public function actionIndex()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['dashboard/index']);
        }
        $this->layout = 'public';
        return $this->render('index');
    }

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['dashboard/index']);
        }

        $this->layout = 'public';
        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $user = $model->getIdentityUser();
            if ($user) {
                $user->updateAttributes(['failed_login_attempts' => 0]);
                // Optional second factor: emailed 6-digit code (LOGIN_OTP=true).
                if (!empty(Yii::$app->params['loginOtp'])) {
                    return $this->beginEmailOtp($user, (bool) $model->rememberMe);
                }
                Yii::$app->user->login($user, (bool) $model->rememberMe ? 3600 * 24 * 30 : 0);
                $user->touchLastLogin();
                Yii::$app->session->setFlash('success', 'Welcome back, ' . Yii::$app->formatter->asText($user->name) . '.');
                return $this->redirect(['dashboard/index']);
            }
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Second step: verify email OTP and complete Yii session login.
     */
    public function actionVerifyOtp()
    {
        $this->layout = 'public';
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['dashboard/index']);
        }
        $pendingId = Yii::$app->session->get('pendingOtpUserId');
        if (!$pendingId) {
            Yii::$app->session->setFlash('warning', 'Sign in session expired. Please enter your username and password again.');
            return $this->redirect(['site/login']);
        }

        $model = new OtpVerifyForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->consumeOtp();
            $user = User::findIdentity((int) $pendingId);
            if (!$user) {
                Yii::$app->session->remove('pendingOtpUserId');
                Yii::$app->session->remove('otpRememberMe');
                Yii::$app->session->setFlash('error', 'Account is no longer available.');
                return $this->redirect(['site/login']);
            }
            $remember = (bool) Yii::$app->session->get('otpRememberMe', true);
            Yii::$app->session->remove('pendingOtpUserId');
            Yii::$app->session->remove('otpRememberMe');
            Yii::$app->user->login($user, $remember ? 3600 * 24 * 30 : 0);
            $user->touchLastLogin();
            Yii::$app->session->setFlash('success', 'Welcome back, ' . Yii::$app->formatter->asText($user->name) . '.');
            return $this->redirect(['dashboard/index']);
        }

        return $this->render('verify-otp', [
            'model' => $model,
        ]);
    }

    public function actionRequestPasswordReset()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['dashboard/index']);
        }
        $this->layout = 'public';

        $model = new PasswordResetRequestForm();
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->sendResetEmail()) {
            Yii::$app->session->setFlash('success', 'If the email exists, a password reset link has been sent.');
            return $this->redirect(['site/login']);
        }

        return $this->render('request-password-reset', [
            'model' => $model,
        ]);
    }

    public function actionResetPassword(string $token)
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['dashboard/index']);
        }
        $this->layout = 'public';

        $model = new ResetPasswordForm($token);
        if (!$model->isTokenValid()) {
            Yii::$app->session->setFlash('danger', 'This password reset link is invalid or has expired.');
            return $this->redirect(['site/request-password-reset']);
        }

        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'Password updated. You can now sign in.');
            return $this->redirect(['site/login']);
        }

        return $this->render('reset-password', [
            'model' => $model,
        ]);
    }

    private function beginEmailOtp(User $user, bool $rememberMe): Response
    {
        $userId = (int) $user->id;
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = OtpHelper::hashForUser($code, $userId);

        Yii::$app->db->createCommand()->delete('login_otp', [
            'user_id' => $userId,
            'consumed_at' => null,
        ])->execute();

        Yii::$app->db->createCommand()->insert('login_otp', [
            'user_id' => $userId,
            'code_hash' => $hash,
            'purpose' => 'login',
            'expires_at' => new Expression("CURRENT_TIMESTAMP + INTERVAL '10 minutes'"),
            'consumed_at' => null,
        ])->execute();

        Yii::$app->session->set('pendingOtpUserId', $userId);
        Yii::$app->session->set('otpRememberMe', $rememberMe);

        try {
            $sent = Yii::$app->mailer->compose()
                ->setTo($user->email)
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setSubject('Your ECTRTS sign-in code')
                ->setTextBody("Hello {$user->name},\n\nYour one-time sign-in code is: {$code}\n\nIt expires in 10 minutes.\n")
                ->send();
        } catch (\Throwable $e) {
            Yii::error('OTP email failed: ' . $e->getMessage(), __METHOD__);
            $sent = false;
        }

        if (!$sent) {
            Yii::$app->session->setFlash('warning', 'Email could not be sent. If you use file transport, check that runtime/mail is writable. Use the code shown below in development.');
        }

        if (!empty(Yii::$app->params['demoShowOtp'])) {
            Yii::$app->session->addFlash('info', "Demo mode — your sign-in code is {$code}.");
        }

        $mailHint = '';
        if (Yii::$app->mailer->useFileTransport) {
            $mailHint = ' With file transport, open the generated file under ' . Yii::getAlias('@runtime/mail') . '.';
        }
        Yii::$app->session->addFlash('success', 'Enter the 6-digit code to continue.' . $mailHint);
        return $this->redirect(['site/verify-otp']);
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->contact(Yii::$app->params['adminEmail'])) {
            Yii::$app->session->setFlash('contactFormSubmitted');
            return $this->refresh();
        }
        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    public function actionAbout()
    {
        return $this->render('about');
    }
}
