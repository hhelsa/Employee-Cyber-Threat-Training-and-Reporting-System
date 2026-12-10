<?php

/** @var yii\web\View $this */
/** @var app\models\ProfileForm $model */
/** @var app\models\User $user */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'My profile';
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-3"><?= Html::encode($this->title) ?></h1>

<div class="row g-4">
    <div class="col-lg-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 card-title mb-3">Contact &amp; name</h2>
                <?php $form = ActiveForm::begin(); ?>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= Html::encode($user->username) ?>" readonly disabled>
                    <div class="form-text">Username is managed by IT and cannot be changed here.</div>
                </div>

                <?= $form->field($model, 'firstname')->textInput(['maxlength' => true]) ?>
                <?= $form->field($model, 'lastname')->textInput(['maxlength' => true]) ?>
                <?= $form->field($model, 'email')->textInput(['type' => 'email', 'maxlength' => true]) ?>

                <div class="d-grid d-sm-flex gap-2">
                    <?= Html::submitButton('Save changes', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('Change password', ['profile/password'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
    
</div>
