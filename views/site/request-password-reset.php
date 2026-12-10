<?php

/** @var yii\web\View $this */
/** @var app\models\PasswordResetRequestForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Reset password';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="ectvs-hero" style="padding: 4rem 0 3.5rem;">
    <div class="container">
        <div class="auth-panel py-0">
            <div class="text-center mb-4">
                <div class="ectvs-badge">Account recovery</div>
                <h1 class="h3 mb-1 text-white"><?= Html::encode($this->title) ?></h1>
                <p class="text-secondary small mb-0">Enter your email and we’ll send a reset link.</p>
            </div>
            <div class="card">
                <div class="card-body p-4">
                    <?php $form = ActiveForm::begin(['id' => 'reset-request-form']); ?>

                    <?= $form->field($model, 'email')->textInput(['autofocus' => true, 'autocomplete' => 'email']) ?>

                    <div class="d-grid gap-2">
                        <?= Html::submitButton('Send reset link', ['class' => 'btn btn-info btn-lg']) ?>
                    </div>

                    <div class="text-center mt-3">
                        <?= Html::a('Back to sign in', ['/site/login'], ['class' => 'small']) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
            <p class="text-center text-secondary small mt-3 mb-0">
                If your email is registered, you’ll receive a link shortly.
            </p>
        </div>
    </div>
</div>

