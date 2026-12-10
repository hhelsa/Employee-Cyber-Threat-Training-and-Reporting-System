<?php

namespace app\controllers;

use Yii;
use yii\db\Expression;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use app\models\User;
use app\models\Department;

class TeamController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            /** @var User $u */
                            $u = Yii::$app->user->identity;
                            return $u->isDepartmentHead() || $u->isItStaff();
                        },
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        /** @var User $viewer */
        $viewer = Yii::$app->user->identity;
        if ($viewer->isDepartmentHead() && !$viewer->isItStaff()) {
            if (!$viewer->department_id) {
                throw new ForbiddenHttpException('No department is assigned to your account.');
            }
        }

        // IT admins can see both active + inactive accounts to allow reactivation.
        $query = User::find();
        if (!$viewer->isItStaff()) {
            $query->where(['status' => User::STATUS_ACTIVE]);
        } else {
            $query->where(['in', 'status', [User::STATUS_ACTIVE, User::STATUS_INACTIVE, User::STATUS_LOCKED]]);
        }
        if ($viewer->isDepartmentHead() && !$viewer->isItStaff()) {
            $query->andWhere(['department_id' => $viewer->department_id])->andWhere(['!=', 'id', $viewer->id]);
        }
        $members = $query->orderBy(['name' => SORT_ASC])->limit(100)->all();

        $ids = array_map(static fn (User $m) => $m->id, $members);
        $enrolStats = [];
        if ($ids !== []) {
            $rows = (new Query())
                ->from('training_enrolment')
                ->select(['user_id', 'status', 'cnt' => new Expression('COUNT(*)')])
                ->where(['user_id' => $ids])
                ->groupBy(['user_id', 'status'])
                ->all();
            foreach ($rows as $r) {
                $enrolStats[$r['user_id']][$r['status']] = (int) $r['cnt'];
            }
        }

        return $this->render('index', [
            'members' => $members,
            'enrolStats' => $enrolStats,
            'viewer' => $viewer,
            'departments' => $viewer->isItStaff() ? Department::find()->orderBy(['name' => SORT_ASC])->all() : [],
        ]);
    }

    public function actionCreateUser()
    {
        /** @var User $viewer */
        $viewer = Yii::$app->user->identity;
        if (!$viewer->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can add users.');
        }
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['team/index']);
        }

        $post = Yii::$app->request->post('User', []);
        $u = new User();
        $u->firstname = trim((string) ($post['firstname'] ?? ''));
        $u->lastname = trim((string) ($post['lastname'] ?? ''));
        $u->username = trim((string) ($post['username'] ?? ''));
        $u->email = trim((string) ($post['email'] ?? ''));
        $u->department_id = ($post['department_id'] ?? null) !== '' ? (int) ($post['department_id'] ?? 0) : null;
        $role = (string) ($post['role'] ?? User::ROLE_STAFF);
        $u->role = in_array($role, [User::ROLE_IT_ADMIN, User::ROLE_STAFF], true) ? $role : User::ROLE_STAFF;
        $u->status = User::STATUS_ACTIVE;
        $u->failed_login_attempts = 0;

        if ($u->username === '' || $u->email === '' || $u->firstname === '' || $u->lastname === '') {
            Yii::$app->session->setFlash('danger', 'Firstname, lastname, username, and email are required.');
            return $this->redirect(['team/index']);
        }

        $password = (string) ($post['password'] ?? '');
        $passwordConfirm = (string) ($post['passwordConfirm'] ?? '');
        if (trim($password) === '') {
            Yii::$app->session->setFlash('danger', 'Password is required when creating a user.');
            return $this->redirect(['team/index']);
        }
        if (strlen($password) < 8) {
            Yii::$app->session->setFlash('danger', 'Password must be at least 8 characters.');
            return $this->redirect(['team/index']);
        }
        if ($password !== $passwordConfirm) {
            Yii::$app->session->setFlash('danger', 'Password confirmation does not match.');
            return $this->redirect(['team/index']);
        }
        $u->setPassword($password);

        if ($u->save()) {
            Yii::$app->session->setFlash('success', "User created. {$u->username} can now log in with the password you set.");
        } else {
            Yii::$app->session->setFlash('danger', 'Failed to create user: ' . json_encode($u->errors));
        }

        return $this->redirect(['team/index']);
    }

    public function actionResetPassword(int $id)
    {
        /** @var User $viewer */
        $viewer = Yii::$app->user->identity;
        if (!$viewer->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can reset passwords.');
        }
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['team/index']);
        }

        $u = User::findOne(['id' => $id]);
        if (!$u) {
            Yii::$app->session->setFlash('danger', 'User not found.');
            return $this->redirect(['team/index']);
        }

        $newPassword = Yii::$app->security->generateRandomString(12) . '#';
        $u->setPassword($newPassword);
        $u->failed_login_attempts = 0;
        if ($u->status === User::STATUS_LOCKED) {
            $u->status = User::STATUS_ACTIVE;
        }

        if (!$u->save(false, ['password_hash', 'failed_login_attempts', 'status'])) {
            Yii::$app->session->setFlash('danger', 'Failed to reset password.');
            return $this->redirect(['team/index']);
        }

        // Notify user (best-effort, don’t block UI if mail fails).
        $emailSent = false;
        try {
            if (trim((string) $u->email) !== '') {
                $emailSent = (bool) Yii::$app->mailer->compose()
                    ->setTo($u->email)
                    ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                    ->setSubject('Your ECTRTS password was reset')
                    ->setTextBody(
                        "Hello {$u->name},\n\n" .
                        "Your password has been reset by an administrator.\n" .
                        "Username: {$u->username}\n" .
                        "Temporary password: {$newPassword}\n\n" .
                        "Please sign in and change it as soon as possible.\n"
                    )
                    ->send();
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $msg = "Password reset for {$u->username}. Temporary password: {$newPassword}";
        if ($emailSent) {
            $msg .= ' (emailed to user)';
        } else {
            $msg .= ' (email not sent)';
        }
        Yii::$app->session->setFlash('success', $msg);
        return $this->redirect(['team/index']);
    }

    public function actionToggleActive(int $id)
    {
        /** @var User $viewer */
        $viewer = Yii::$app->user->identity;
        if (!$viewer->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can change user status.');
        }
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['team/index']);
        }

        $u = User::findOne(['id' => $id]);
        if (!$u) {
            Yii::$app->session->setFlash('danger', 'User not found.');
            return $this->redirect(['team/index']);
        }
        if ((int) $u->id === (int) $viewer->id) {
            Yii::$app->session->setFlash('warning', 'You cannot deactivate your own account.');
            return $this->redirect(['team/index']);
        }

        $current = (string) $u->status;
        $next = $current === User::STATUS_INACTIVE ? User::STATUS_ACTIVE : User::STATUS_INACTIVE;
        $u->status = $next;
        if ($next === User::STATUS_ACTIVE) {
            $u->failed_login_attempts = 0;
            $u->locked_until = null;
        }

        if ($u->save(false, ['status', 'failed_login_attempts', 'locked_until'])) {
            Yii::$app->session->setFlash('success', "User {$u->username} is now {$next}.");
        } else {
            Yii::$app->session->setFlash('danger', 'Failed to update user status.');
        }
        return $this->redirect(['team/index']);
    }
}
