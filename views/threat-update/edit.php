<?php
/**
 * Admin View: Create / Edit Threat Update
 */
/** @var yii\web\View $this */
/** @var app\models\ThreatUpdate $model */
/** @var app\models\Department[] $departments */
/** @var app\models\TrainingModule[] $modules */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$isNew = $model->isNewRecord;
$this->title = $isNew ? 'New Threat Update' : 'Edit Threat Update';
$this->params['breadcrumbs'][] = ['label' => 'Threat Updates', 'url' => ['/threat-update/admin']];
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 ectvs-page-title mb-4"><?= Html::encode($this->title) ?></h1>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'threat-update-form']); ?>

        <?= $form->field($model, 'title')->textInput(['maxlength' => 512, 'placeholder' => 'e.g. New WhatsApp Phishing Campaign Detected'])->label('Threat Title') ?>

        <?= $form->field($model, 'description')->textarea(['rows' => 6, 'placeholder' => "Describe the threat in detail:\n- What type of attack is it?\n- How are employees being targeted?\n- What should employees do if they receive this?"])->label('Description / Details') ?>

        <div class="row g-3">
            <div class="col-md-6">
                <?= $form->field($model, 'department_id')->dropDownList(
                    array_merge(['' => '— All Departments —'], \yii\helpers\ArrayHelper::map($departments, 'id', 'name')),
                    ['class' => 'form-select']
                )->label('Target Department (leave blank for all)') ?>
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'training_module_id')->dropDownList(
                    array_merge(['' => '— No linked module —'], \yii\helpers\ArrayHelper::map($modules, 'id', 'title')),
                    ['class' => 'form-select']
                )->label('Link to Training Module (optional)') ?>
            </div>
        </div>

        <div class="mt-3 d-flex gap-2">
            <?= Html::submitButton($isNew ? 'Save as Draft' : 'Save Changes', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Cancel', ['/threat-update/admin'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
