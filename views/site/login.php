<?php

/** @var yii\web\View $this */
/** @var app\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Sign in';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="ectvs-hero" style="padding: 4rem 0 3.5rem;">
    <div class="container">
        <div class="auth-panel py-0">
            <div class="text-center mb-4">
                <div class="ectvs-badge">Sign in</div>
                <h1 class="h3 mb-1 text-white"><?= Html::encode($this->title) ?></h1>
                <p class="text-secondary small mb-0">Use your username and password to continue.</p>
            </div>
            <div class="card">
                <div class="card-body p-4">
                    <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

                    <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'autocomplete' => 'username']) ?>

                    <?= $form->field($model, 'password')->passwordInput(['autocomplete' => 'current-password']) ?>

                    <!-- <?= ''//$form->field($model, 'rememberMe')->checkbox() ?> -->

                    <div class="d-grid gap-2">
                        <?= Html::submitButton('Sign in', ['class' => 'btn btn-info btn-lg', 'name' => 'login-button']) ?>
                    </div>

                    <div class="text-center mt-3">
                        <?= Html::a('Forgot password?', ['/site/request-password-reset'], ['class' => 'small']) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
            <p class="text-center text-secondary small mt-3 mb-0">
                Having trouble? Contact IT support.
            </p>
        </div>
    </div>
</div>
