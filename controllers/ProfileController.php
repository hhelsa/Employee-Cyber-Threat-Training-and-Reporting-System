<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use app\models\User;
use app\models\ProfileForm;
use app\models\ChangePasswordForm;

class ProfileController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $model = new ProfileForm($user);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Your profile has been updated.');
            return $this->redirect(['profile/index']);
        }
        return $this->render('index', [
            'model' => $model,
            'user' => $user,
        ]);
    }

    public function actionPassword()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $model = new ChangePasswordForm($user);
        if ($model->load(Yii::$app->request->post()) && $model->changePassword()) {
            Yii::$app->session->setFlash('success', 'Your password has been changed.');
            return $this->redirect(['profile/index']);
        }
        return $this->render('password', [
            'model' => $model,
        ]);
    }
}
