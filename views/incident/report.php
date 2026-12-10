<?php

/** @var yii\web\View $this */
/** @var app\models\IncidentReportForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Report a cyber incident';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-2"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">Provide enough detail for IT to triage quickly. You will receive a reference number by email.</p>
    </div>
    <div class="text-muted small">
        <div><strong>Tip:</strong> If this is urgent, also call IT after submitting.</div>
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
                        <?= $form->field($model, 'category')->dropDownList(
                            \app\models\IncidentReportForm::categories(),
                            ['class' => 'form-select', 'prompt' => '— Select threat type —']
                        ) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'occurred_at')->input('datetime-local') ?>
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
                ])->hint('Up to 5 files. Max 5MB each. Avoid passwords/secret keys in screenshots.') ?>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-3">
                    <?= Html::submitButton('Submit report', ['class' => 'btn btn-danger']) ?>
                    <?= Html::a('Cancel', ['/dashboard/index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card bg-light border-0 mb-3">
            <div class="card-body small">
                <div class="fw-semibold mb-2">What to attach</div>
                <ul class="mb-0 ps-3">
                    <li>Screenshot of the email/message or error (no passwords).</li>
                    <li>Suspicious attachment (don’t open it).</li>
                    <li>Logs or filenames if your device was flagged.</li>
                </ul>
            </div>
        </div>
        <div class="card bg-light border-0">
            <div class="card-body small">
                <div class="fw-semibold mb-2">Examples</div>
                <ul class="mb-0 ps-3">
                    <li>Unexpected MFA prompts or password resets you did not request.</li>
                    <li>Links that look slightly “off” from a known sender.</li>
                    <li>Lost device or unknown USB found in secure areas.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
