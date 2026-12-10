<?php

/** @var yii\web\View $this */
/** @var app\models\ChangePasswordForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Change password';
$this->params['breadcrumbs'][] = ['label' => 'My profile', 'url' => ['profile/index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-3"><?= Html::encode($this->title) ?></h1>

<div class="row">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <?php $form = ActiveForm::begin(); ?>

                <?= $form->field($model, 'current_password')->passwordInput(['autocomplete' => 'current-password']) ?>
                <?= $form->field($model, 'password')->passwordInput(['autocomplete' => 'new-password']) ?>
                <?= $form->field($model, 'passwordConfirm')->passwordInput(['autocomplete' => 'new-password']) ?>

                <div class="d-flex gap-2 flex-wrap">
                    <?= Html::submitButton('Update password', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('Back to profile', ['profile/index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>
