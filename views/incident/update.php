<?php

/** @var yii\web\View $this */
/** @var app\models\IncidentReportUpdateForm $model */
/** @var app\models\IncidentReport $report */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Edit incident ' . $report->reference_number;
$this->params['breadcrumbs'][] = ['label' => 'My incidents', 'url' => ['/incident/my-reports']];
$this->params['breadcrumbs'][] = ['label' => 'Incident ' . $report->reference_number, 'url' => ['/incident/view', 'id' => $report->id]];
$this->params['breadcrumbs'][] = 'Edit';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-2"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">You can edit while the incident is still open.</p>
    </div>
    <div class="d-flex gap-2">
        <?= Html::a('Cancel', ['/incident/view', 'id' => $report->id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card ectvs-panel">
            <div class="card-body">
                <?php $form = ActiveForm::begin([
                    'options' => ['enctype' => 'multipart/form-data'],
                ]); ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <?= $form->field($model, 'category')->dropDownList((new \app\models\IncidentReportForm())->categoryOptions(), ['prompt' => 'Select a category']) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'occurred_at')->textInput() ?>
                    </div>
                </div>

                <?= $form->field($model, 'description')->textarea([
                    'rows' => 7,
                    'placeholder' => "Describe what happened.\nInclude sender, subject, URLs, device name, and any steps you already took.",
                ]) ?>

                <?= $form->field($model, 'attachments[]')->fileInput([
                    'multiple' => true,
                    'accept' => '.png,.jpg,.jpeg,.pdf,.txt,.log,.csv,.doc,.docx,.xls,.xlsx',
                    'value' => null,
                ])->hint('Optional: add more files. Up to 5 files, max 5MB each.') ?>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-3">
                    <?= Html::submitButton('Save changes', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('Back', ['/incident/view', 'id' => $report->id], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card bg-light border-0">
            <div class="card-body small">
                <div class="fw-semibold mb-2">Existing attachments</div>
                <?php if ($report->attachments): ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($report->attachments as $a): ?>
                            <li class="mb-1">
                                <?= Html::a(
                                    Html::encode($a->original_name),
                                    ['/incident/attachment-download', 'id' => $a->id],
                                    ['class' => 'link-primary']
                                ) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted">No attachments.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

