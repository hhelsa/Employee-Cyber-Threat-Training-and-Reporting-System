<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * Admin View: Create / edit a phishing simulation campaign
 */

/** @var yii\web\View $this */
/** @var app\models\SimulationCampaign $model */
/** @var app\models\Department[] $departments */

use app\models\SimulationCampaign;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\ArrayHelper;

$isNew = $model->isNewRecord;
$this->title = $isNew ? 'New Phishing Simulation' : 'Edit Campaign';
$this->params['breadcrumbs'][] = ['label' => 'Phishing Simulations', 'url' => ['/email-simulation/index']];
$this->params['breadcrumbs'][] = $this->title;

$templates = SimulationCampaign::templates();
?>

<h1 class="h2 ectvs-page-title mb-4"><?= Html::encode($this->title) ?></h1>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <?php $form = ActiveForm::begin(['id' => 'simulation-form']); ?>

                <?= $form->field($model, 'name')->textInput(['maxlength' => 255, 'placeholder' => 'e.g. Q4 MoMo PIN reset test — Finance']) ?>

                <?= $form->field($model, 'template')->dropDownList(SimulationCampaign::templateOptions(), ['class' => 'form-select', 'id' => 'sim-template']) ?>

                <?= $form->field($model, 'departmentIds')->checkboxList(
                    ArrayHelper::map($departments, 'id', 'name'),
                    ['class' => 'd-flex flex-wrap gap-3']
                )->hint('Employees and department heads in these departments receive the email. IT admins are never targeted.') ?>

                <?= $form->field($model, 'send_at')->input('datetime-local')->hint('Scheduled campaigns are sent by "Send now" or by the scheduler command once this time passes.') ?>

                <div class="mt-3 d-flex gap-2">
                    <?= Html::submitButton($isNew ? 'Schedule campaign' : 'Save changes', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('Cancel', ['/email-simulation/index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card ectvs-panel">
            <div class="card-header fw-semibold py-3"><i class="bi bi-eye me-2 text-primary"></i>Email preview</div>
            <div class="card-body small">
                <?php foreach ($templates as $key => $t): ?>
                    <div class="sim-preview" data-template="<?= Html::encode($key) ?>" style="<?= $key === $model->template ? '' : 'display:none' ?>">
                        <div><span class="text-muted">From:</span> <?= Html::encode($t['sender_name']) ?> &lt;<?= Html::encode($t['sender_email']) ?>&gt;</div>
                        <div class="mb-2"><span class="text-muted">Subject:</span> <strong><?= Html::encode($t['subject']) ?></strong></div>
                        <div class="border rounded p-3 bg-light" style="white-space:pre-wrap"><?= Html::encode(strtr($t['body'], ['{name}' => 'Jane Doe', '{link}' => '[tracking link]'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
document.getElementById('sim-template').addEventListener('change', function () {
    document.querySelectorAll('.sim-preview').forEach(function (el) {
        el.style.display = el.dataset.template === this.value ? '' : 'none';
    }, this);
});
JS);
