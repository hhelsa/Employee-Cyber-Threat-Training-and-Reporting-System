<?php

/** @var yii\web\View $this */
/** @var app\models\IncidentReport $report */
/** @var bool $canEdit */

use yii\bootstrap5\Html;

$this->title = 'Incident ' . $report->reference_number;
$this->params['breadcrumbs'][] = ['label' => 'My incidents', 'url' => ['/incident/my-reports']];
$this->params['breadcrumbs'][] = $this->title;

$normalizedStatus = \app\models\IncidentReport::normalizeStatus((string) $report->status);
$badge = $normalizedStatus === \app\models\IncidentReport::STATUS_CLOSED ? 'success' : 'primary';
$statusLabel = strtoupper($normalizedStatus);

$latest = $report->latestStatusLog;
?>

<div class="card ectvs-panel ectvs-incident-hero mb-4">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between align-items-start gap-3">
        <div class="min-w-0">
            
            <h1 class="h2 ectvs-page-title mb-0 text-truncate" title="">
                <?= Html::encode($this->title) ?>
            </h1>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <?= Html::a('<i class="bi bi-arrow-left"></i><span class="ms-2">Back</span>', ['/incident/my-reports'], ['class' => 'btn btn-outline-secondary', 'encode' => false]) ?>
            <?php if ($canEdit): ?>
                <?= Html::a('<i class="bi bi-pencil-square"></i><span class="ms-2">Edit</span>', ['/incident/update', 'id' => $report->id], ['class' => 'btn btn-primary', 'encode' => false]) ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card ectvs-panel">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>What happened</span>
                <span class="small text-muted">Reported by you</span>
            </div>
            <div class="card-body">
                <div class="ectvs-prose"><?= Html::encode($report->description) ?></div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card ectvs-panel mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="fw-semibold">Attachments</div>
                    <span class="badge text-bg-secondary"><?= (int) count($report->attachments) ?></span>
                </div>
                <?php if ($report->attachments): ?>
                    <div class="list-group list-group-flush ectvs-list-tight">
                        <?php foreach ($report->attachments as $a): ?>
                            <?= Html::a(
                                '<div class="d-flex align-items-start justify-content-between gap-2">' .
                                '<div class="min-w-0">' .
                                '<div class="fw-medium text-truncate">' . Html::encode($a->original_name) . '</div>' .
                                '<div class="small text-muted">' . Html::encode($a->created_at) . '</div>' .
                                '</div>' .
                                '<div class="text-muted"><i class="bi bi-download"></i></div>' .
                                '</div>',
                                ['/incident/attachment-download', 'id' => $a->id],
                                ['class' => 'list-group-item list-group-item-action', 'encode' => false]
                            ) ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">No attachments uploaded.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card ectvs-panel">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Status updates</span>
                <span class="badge text-bg-light text-dark border"><?= (int) count($report->statusLogs) ?></span>
            </div>
            <div class="card-body">
                <?php
                /** @var app\models\User|null $u */
                $u = Yii::$app->user->identity;
                $canUpdateStatus = $u && $u->isItAdmin();
                ?>

                <?php if ($canUpdateStatus): ?>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="fw-semibold mb-2">Update status</div>
                        <?= Html::beginForm(['/admin/incident-status', 'id' => (int) $report->id], 'post', ['class' => 'd-flex flex-column gap-2']) ?>
                        <div class="d-flex gap-2">
                            <select name="status" class="form-select form-select-sm" required>
                                <?php foreach (\app\models\IncidentReport::allowedStatusesForSuperAdmin() as $st): ?>
                                    <option value="<?= Html::encode($st) ?>" <?= $st === $normalizedStatus ? 'selected' : '' ?>>
                                        <?= Html::encode(strtoupper($st)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <textarea name="reason" class="form-control form-control-sm" rows="3" required
                                  placeholder="Reason is required when updating incident status."></textarea>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-sm btn-primary">Save status</button>
                        </div>
                        <?= Html::endForm() ?>
                    </div>
                <?php endif; ?>

                <?php if ($report->statusLogs): ?>
                    <div class="ectvs-timeline">
                        <?php foreach ($report->statusLogs as $log): ?>
                            <div class="">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-uppercase">
                                            <?= Html::encode(strtoupper(\app\models\IncidentReport::normalizeStatus((string) $log->to_status))) ?>
                                        </div>
                                        <div class="small text-muted">
                                            <?= Html::encode($log->created_at) ?>
                                            <?php if ($log->changer): ?>
                                                • <?= Html::encode($log->changer->name ?: $log->changer->email) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if (trim((string) $log->notes) !== ''): ?>
                                    <div class="small text-body mt-2 ectvs-prose-sm"><?= Html::encode($log->notes) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">No status updates yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

