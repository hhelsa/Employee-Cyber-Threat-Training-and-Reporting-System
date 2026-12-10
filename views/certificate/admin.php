<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * View: All certificates (IT Admin) — rendered by CertificateController::actionIndex for IT staff.
 */

/** @var yii\web\View $this */
/** @var app\models\Certificate[] $certificates */

use yii\bootstrap5\Html;

$this->title = 'Certificates';
$this->params['breadcrumbs'][] = $this->title;

$active = count(array_filter($certificates, fn($c) => $c->status === 'active'));
$revoked = count($certificates) - $active;
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">Certificates issued automatically when employees pass a training quiz.</p>
    </div>
    <div class="d-flex gap-2">
        <span class="badge rounded-pill text-bg-success fs-6"><?= $active ?> active</span>
        <span class="badge rounded-pill text-bg-danger fs-6"><?= $revoked ?> revoked</span>
        <?= Html::a('<i class="bi bi-search me-1"></i>Verify a code', ['/certificate/verify'], ['class' => 'btn btn-sm btn-outline-primary', 'encode' => false]) ?>
    </div>
</div>

<?php if (!$certificates): ?>
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-patch-check fs-1 text-muted d-block mb-3"></i>
            <h5 class="text-muted">No certificates issued yet</h5>
        </div>
    </div>
<?php else: ?>
    <div class="card ectvs-panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Module</th>
                        <th>Code</th>
                        <th>Issued</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($certificates as $cert): ?>
                        <tr>
                            <td class="fw-medium"><?= Html::encode($cert->user ? $cert->user->name : '—') ?></td>
                            <td><?= Html::encode($cert->module ? $cert->module->title : '—') ?></td>
                            <td><code class="small"><?= Html::encode($cert->certificate_code) ?></code></td>
                            <td class="text-muted small"><?= Html::encode($cert->issue_date) ?></td>
                            <td>
                                <span class="badge <?= $cert->status === 'active' ? 'text-bg-success' : 'text-bg-danger' ?>">
                                    <?= $cert->status === 'active' ? 'Active' : 'Revoked' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <?= Html::a('View', ['/certificate/view', 'id' => $cert->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                                    <?php if ($cert->status === 'active'): ?>
                                        <?= Html::a('PDF', ['/certificate/download', 'id' => $cert->id], ['class' => 'btn btn-sm btn-outline-primary', 'data-pjax' => 0]) ?>
                                        <?= Html::beginForm(['/certificate/revoke', 'id' => $cert->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('Revoke', ['class' => 'btn btn-sm btn-outline-danger', 'onclick' => 'return confirm("Revoke this certificate?")']) ?>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
