<?php

/** @var yii\web\View $this */
/** @var app\models\OtpVerifyForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Email verification';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="auth-panel py-4">
    <div class="text-center mb-4">
        <h1 class="h3 mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted small mb-0">Enter the 6-digit code we sent to your inbox.</p>
    </div>
    <div class="card">
        <div class="card-body p-4">
            <?php $form = ActiveForm::begin(['id' => 'otp-form']); ?>

            <?= $form->field($model, 'code')->textInput([
                'maxlength' => 6,
                'inputmode' => 'numeric',
                'pattern' => '[0-9]*',
                'autocomplete' => 'one-time-code',
                'placeholder' => '000000',
            ]) ?>

            <div class="d-grid gap-2">
                <?= Html::submitButton('Verify & sign in', ['class' => 'btn btn-primary btn-lg']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
    <p class="text-center mt-3">
        <?= Html::a('← Back to sign in', ['/site/login'], ['class' => 'small']) ?>
    </p>
</div>
