<?php
/**
 * View: Single Certificate (visual display for employee & admin)
 */
/** @var yii\web\View $this */
/** @var app\models\Certificate $cert */

use yii\bootstrap5\Html;

$this->title = 'Certificate — ' . ($cert->module ? $cert->module->title : $cert->certificate_code);
$this->params['breadcrumbs'][] = ['label' => 'My Certificates', 'url' => ['/certificate/index']];
$this->params['breadcrumbs'][] = 'View';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card border-2 shadow text-center" style="border-color:#1e40af!important;">
            <div class="card-header py-4"
                 style="background:linear-gradient(135deg,#1e40af,#3b82f6);">
                <i class="bi bi-patch-check-fill text-white" style="font-size:3rem;"></i>
                <div class="text-white text-opacity-75 fw-semibold mt-2"
                     style="letter-spacing:.1em;text-transform:uppercase;font-size:.8rem;">Certificate of Completion</div>
            </div>
            <div class="card-body py-4">
                <p class="text-muted mb-1">This certifies that</p>
                <h3 class="fw-bold text-primary mb-1"><?= Html::encode($cert->user ? $cert->user->name : '—') ?></h3>
                <p class="text-muted mb-2">has successfully completed</p>
                <h4 class="fw-bold text-dark mb-3"><?= Html::encode($cert->module ? $cert->module->title : '—') ?></h4>
                <hr>
                <div class="row g-3 text-center mt-1">
                    <div class="col-6">
                        <div class="small text-muted">Issue Date</div>
                        <div class="fw-semibold"><?= Html::encode($cert->issue_date) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="small text-muted">Status</div>
                        <span class="badge <?= $cert->status === 'active' ? 'text-bg-success' : 'text-bg-danger' ?>">
                            <?= $cert->status === 'active' ? 'Active' : 'Revoked' ?>
                        </span>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="small text-muted">Certificate ID</div>
                    <code class="text-primary"><?= Html::encode($cert->certificate_code) ?></code>
                </div>
            </div>
            <?php if ($cert->status === 'active'): ?>
            <div class="card-footer bg-white pb-3 d-flex gap-2 justify-content-center">
                <?= Html::a('<i class="bi bi-download me-1"></i>Download PDF',
                    ['/certificate/download', 'id' => $cert->id],
                    ['class' => 'btn btn-primary', 'encode' => false]) ?>
                <?= Html::a('Back to My Certificates', ['/certificate/index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
