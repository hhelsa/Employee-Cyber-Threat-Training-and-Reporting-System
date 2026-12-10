<?php
/**
 * View: Single Threat Update Detail
 */
/** @var yii\web\View $this */
/** @var app\models\ThreatUpdate $update */

use yii\bootstrap5\Html;

$this->title = $update->title;
$this->params['breadcrumbs'][] = ['label' => 'Cyber Threat Updates', 'url' => ['/threat-update/index']];
$this->params['breadcrumbs'][] = Html::encode($this->title);
?>

<div class="alert alert-danger border-2 d-flex align-items-start gap-3 mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-3 mt-1"></i>
    <div>
        <h4 class="alert-heading mb-1"><?= Html::encode($update->title) ?></h4>
        <div class="small">Published: <?= Html::encode(substr((string)$update->created_at, 0, 10)) ?>
            <?php if ($update->department): ?> · Dept: <strong><?= Html::encode($update->department->name) ?></strong><?php endif; ?>
        </div>
    </div>
</div>

<div class="card ectvs-panel mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-info-circle text-primary me-2"></i>Threat Details</div>
    <div class="card-body">
        <div style="white-space:pre-wrap;"><?= Html::encode($update->description) ?></div>
    </div>
</div>

<?php if ($update->trainingModule): ?>
    <div class="card border-primary mb-4">
        <div class="card-header text-primary fw-semibold">
            <i class="bi bi-journal-bookmark me-2"></i>Recommended Training Module
        </div>
        <div class="card-body">
            <h5><?= Html::encode($update->trainingModule->title) ?></h5>
            <?php if ($update->trainingModule->description): ?>
                <p class="text-muted"><?= Html::encode($update->trainingModule->description) ?></p>
            <?php endif; ?>
            <?= Html::a(
                '<i class="bi bi-play-circle me-1"></i>Start Training Now',
                ['/training/take', 'id' => $update->training_module_id],
                ['class' => 'btn btn-primary', 'encode' => false]
            ) ?>
        </div>
    </div>
<?php endif; ?>

<?= Html::a('<i class="bi bi-arrow-left me-1"></i>Back to Threat Updates', ['/threat-update/index'], ['class' => 'btn btn-outline-secondary', 'encode' => false]) ?>
