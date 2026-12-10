<?php

/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var app\models\TrainingEnrolment[] $enrolments */
/** @var int $resourcesAssignedCount */
/** @var int $incidentRaisedCount */
/** @var int $quizAttemptsTotal */
/** @var int $attemptedResourcesCount */
/** @var int $pendingResourcesCount */
/** @var int $overdueResourcesCount */

use yii\bootstrap5\Html;

$this->title = 'Dashboard';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-2"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">
            Welcome back, <strong><?= Html::encode($user->name) ?></strong>
            <span class="d-none d-sm-inline"> · </span>
            <span class="badge rounded-pill text-bg-light border"><?= Html::encode(\app\models\User::roleLabel($user->role)) ?></span>
            <?php if ($user->department): ?>
                <span class="d-none d-sm-inline"> · </span>
                <span class="text-secondary"><?= Html::encode($user->department->name) ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?= Html::a('<i class="bi bi-journal-bookmark me-1"></i> Training', ['/training/index'], ['class' => 'btn btn-primary', 'encode' => false]) ?>
        <?= Html::a('<i class="bi bi-shield-exclamation me-1"></i> Report incident', ['/incident/report'], ['class' => 'btn btn-outline-danger', 'encode' => false]) ?>
    </div>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-sm-4">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-inboxes"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Incidents</div>
                    <div class="ectvs-stat-value"><?= (int) $incidentRaisedCount ?></div>
                    <div class="small text-muted">Total raised</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-4">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Attempted</div>
                    <div class="ectvs-stat-value"><?= (int) $quizAttemptsTotal ?></div>
                    <div class="small text-muted">Quiz attempts</div>
                    <div class="small text-muted mt-1">
                        Resources attempted: <strong><?= (int) $attemptedResourcesCount ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-4">
        <div class="card ectvs-stat-card h-100 border-danger border-opacity-25">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Pending</div>
                    <div class="ectvs-stat-value text-danger"><?= (int) $pendingResourcesCount ?></div>
                    <div class="small text-muted">Training enrolments</div>
                    <div class="small text-muted mt-1">
                        Overdue: <strong><?= (int) $overdueResourcesCount ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="card ectvs-panel mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <span class="d-flex align-items-center gap-2">
            <i class="bi bi-list-task text-primary"></i>
            Assigned training
            <span class="badge text-bg-light border"><?= (int) $resourcesAssignedCount ?></span>
        </span>
        <?= Html::a('View all', ['/training/index'], ['class' => 'btn btn-sm btn-link']) ?>
    </div>
    <div class="card-body p-0">
        <?php if (!$enrolments): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                <p class="mb-0">No modules assigned yet. When IT publishes department-targeted training, it will show up here.</p>
            </div>
        <?php else: ?>
            <div class="ectvs-table-wrap">
                <table class="table table-hover align-middle">
                    <thead>
                    <tr>
                        <th>Module</th>
                        <th>Status</th>
                        <th>Due</th>
                        <th class="text-end">Score</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($enrolments as $e): ?>
                        <tr>
                            <td class="fw-medium"><?= Html::encode($e->module ? $e->module->title : 'Module #' . $e->module_id) ?></td>
                            <td>
                                <?php
                                $st = $e->status;
                                $badge = 'secondary';
                                if ($st === 'completed') {
                                    $badge = 'success';
                                } elseif ($st === 'overdue' || ($e->due_at && strtotime($e->due_at) < time() && $st !== 'completed')) {
                                    $badge = 'danger';
                                } elseif ($st === 'in_progress') {
                                    $badge = 'primary';
                                }
                                ?>
                                <span class="badge rounded-pill text-bg-<?= $badge ?>"><?= Html::encode($st) ?></span>
                            </td>
                            <td class="text-muted small"><?= $e->due_at ? Html::encode($e->due_at) : '—' ?></td>
                            <td class="text-end"><?= $e->score !== null ? Html::encode($e->score) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
