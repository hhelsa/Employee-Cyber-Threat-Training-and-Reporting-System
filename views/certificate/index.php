<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * View: My Certificates (Visual Showcase)
 * Change Request: #4 (Certificate Generation Module) + UI/UX #8 (Certificate Showcase)
 */

/** @var yii\web\View $this */
/** @var app\models\Certificate[] $certificates */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'My Certificates';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">Your earned cybersecurity training certificates.</p>
    </div>
</div>

<?php if (!$certificates): ?>
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-patch-check fs-1 text-muted d-block mb-3"></i>
            <h5 class="text-muted">No certificates yet</h5>
            <p class="text-muted">Pass a training module quiz to earn your first certificate.</p>
            <?= Html::a('Go to Training', ['/training/index'], ['class' => 'btn btn-primary mt-2']) ?>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($certificates as $cert): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0 ectvs-cert-card">
                    <div class="card-header text-center py-3"
                         style="background:linear-gradient(135deg,#1e40af,#3b82f6);border-radius:.75rem .75rem 0 0;">
                        <i class="bi bi-patch-check-fill text-white fs-1 d-block mb-1"></i>
                        <div class="small text-white text-opacity-75 fw-semibold"
                             style="letter-spacing:.1em;text-transform:uppercase;">Certificate of Completion</div>
                    </div>
                    <div class="card-body text-center py-3">
                        <h6 class="fw-bold mb-1"><?= Html::encode($cert->module ? $cert->module->title : 'Training Module') ?></h6>
                        <div class="small text-muted mb-2">
                            <i class="bi bi-calendar3 me-1"></i>Issued: <?= Html::encode($cert->issue_date) ?>
                        </div>
                        <div class="small">
                            <span class="text-muted">Cert ID: </span>
                            <code class="small text-primary"><?= Html::encode($cert->certificate_code) ?></code>
                        </div>
                        <?php if ($cert->status === 'revoked'): ?>
                            <div class="badge text-bg-danger mt-2">Revoked</div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white border-0 d-flex gap-2 pb-3 px-3">
                        <?= Html::a(
                            '<i class="bi bi-eye me-1"></i>View',
                            ['/certificate/view', 'id' => $cert->id],
                            ['class' => 'btn btn-outline-primary btn-sm flex-fill', 'encode' => false]
                        ) ?>
                        <?php if ($cert->status === 'active'): ?>
                            <?= Html::a(
                                '<i class="bi bi-download me-1"></i>Download PDF',
                                ['/certificate/download', 'id' => $cert->id],
                                ['class' => 'btn btn-primary btn-sm flex-fill', 'encode' => false]
                            ) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
