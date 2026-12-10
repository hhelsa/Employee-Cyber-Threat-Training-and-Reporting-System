<?php

/** @var yii\web\View $this */
/** @var app\models\ResetPasswordForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Set a new password';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="ectvs-hero" style="padding: 4rem 0 3.5rem;">
    <div class="container">
        <div class="auth-panel py-0">
            <div class="text-center mb-4">
                <div class="ectvs-badge">Password reset</div>
                <h1 class="h3 mb-1 text-white"><?= Html::encode($this->title) ?></h1>
                <p class="text-secondary small mb-0">Choose a strong password you haven’t used before.</p>
            </div>
            <div class="card">
                <div class="card-body p-4">
                    <?php $form = ActiveForm::begin(['id' => 'reset-password-form']); ?>

                    <?= $form->field($model, 'password')->passwordInput(['autocomplete' => 'new-password']) ?>
                    <?= $form->field($model, 'passwordConfirm')->passwordInput(['autocomplete' => 'new-password']) ?>

                    <div class="d-grid gap-2">
                        <?= Html::submitButton('Update password', ['class' => 'btn btn-info btn-lg']) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
            <p class="text-center text-secondary small mt-3 mb-0">
                After updating, you can sign in with your new password.
            </p>
        </div>
    </div>
</div>

