<?php

/** @var yii\web\View $this */
/** @var app\models\User $user */
/** @var int $openIncidents */
/** @var int $closedIncidents */
/** @var int $totalUsers */
/** @var int $departmentsCount */
/** @var int $totalTrainingModules */
/** @var int $activeTrainingModules */
/** @var int $enrolmentsPending */
/** @var int $enrolmentsCompleted */
/** @var int $enrolmentsOverdue */
/** @var int $quizAttemptsTotal */
/** @var int $quizAttemptsPassed */
/** @var float $passRate */
/** @var app\models\IncidentReport[] $recentIncidents */
/** @var array $simStats */
/** @var int $simCampaigns */
/** @var app\models\SimulationCampaign[] $recentCampaigns */

use yii\bootstrap5\Html;

$this->title = 'Dashboard';
$this->params['breadcrumbs'][] = $this->title;

$badgeFor = static function (string $status): string {
    $status = \app\models\IncidentReport::normalizeStatus($status);
    return $status === \app\models\IncidentReport::STATUS_CLOSED ? 'success' : 'primary';
};
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-2">IT Admin Dashboard</h1>
        <p class="text-muted mb-0">
            Welcome back, <strong><?= Html::encode($user->name) ?></strong>
            <span class="d-none d-sm-inline"> · </span>
            <span class="badge rounded-pill text-bg-light border"><?= Html::encode(\app\models\User::roleLabel($user->role)) ?></span>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?= Html::a('Incident queue', ['/admin/incidents'], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Training resources', ['/admin/training'], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::a('Phishing simulations', ['/email-simulation/index'], ['class' => 'btn btn-outline-danger']) ?>
    </div>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-exclamation-diamond"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Open incidents</div>
                    <div class="ectvs-stat-value"><?= (int) $openIncidents ?></div>
                    <div class="small text-muted">Currently open</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Closed incidents</div>
                    <div class="ectvs-stat-value"><?= (int) $closedIncidents ?></div>
                    <div class="small text-muted">Marked closed</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100 border-primary border-opacity-25">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-journal-bookmark"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Training resources</div>
                    <div class="ectvs-stat-value"><?= (int) $activeTrainingModules ?></div>
                    <div class="small text-muted">Active modules (<?= (int) $totalTrainingModules ?> total)</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-check2-all"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Exercises attempted</div>
                    <div class="ectvs-stat-value"><?= (int) $quizAttemptsTotal ?></div>
                    <div class="small text-muted"><?= (int) $quizAttemptsPassed ?> passed</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100 border-danger border-opacity-25">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Pending resources</div>
                    <div class="ectvs-stat-value text-danger"><?= (int) $enrolmentsPending ?></div>
                    <div class="small text-muted">Overdue: <?= (int) $enrolmentsOverdue ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-dark bg-opacity-10 text-dark">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Active accounts</div>
                    <div class="ectvs-stat-value"><?= (int) $totalUsers ?></div>
                    <div class="small text-muted"><?= (int) $departmentsCount ?> departments</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-bar-chart-line"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Pass rate</div>
                    <div class="ectvs-stat-value"><?= (float) $passRate ?>%</div>
                    <div class="small text-muted">Passed / total attempts</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100 border-danger border-opacity-25">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-envelope-exclamation"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Phishing click rate</div>
                    <div class="ectvs-stat-value text-danger"><?= (float) $simStats['click_rate'] ?>%</div>
                    <div class="small text-muted"><?= (int) $simStats['clicked'] ?> of <?= (int) $simStats['sent'] ?> simulated emails</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ectvs-stat-card h-100">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="ectvs-stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-flag"></i>
                </div>
                <div>
                    <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: 0.06em;">Phishing reported</div>
                    <div class="ectvs-stat-value"><?= (float) $simStats['report_rate'] ?>%</div>
                    <div class="small text-muted"><?= (int) $simStats['reported'] ?> reports · <?= (int) $simCampaigns ?> campaigns</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 g-lg-4">
    <div class="col-lg-7">
        <div class="card ectvs-panel mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-task me-2 text-primary"></i>Recent incidents</span>
                <span class="small text-muted">Last <?= count($recentIncidents) ?> updates</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                        <tr>
                            <th class="ps-4">Reference</th>
                            <th>Reporter</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th class="pe-4">Date reported</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentIncidents as $r): ?>
                            <?php $rep = $r->reporter; ?>
                            <tr>
                                <td class="ps-4 fw-semibold"><?= Html::encode($r->reference_number) ?></td>
                                <td>
                                    <?php if ($rep): ?>
                                        <div class="fw-medium"><?= Html::encode($rep->name) ?></div>
                                        <div class="small text-muted">@<?= Html::encode($rep->username) ?></div>
                                    <?php else: ?>
                                        <span class="text-muted">User #<?= (int) $r->user_id ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= Html::encode($r->category) ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $badgeFor((string) $r->status) ?>">
                                        <?= Html::encode(strtoupper(\app\models\IncidentReport::normalizeStatus((string) $r->status))) ?>
                                    </span>
                                </td>
                                <td class="pe-4 small text-muted"><?= Html::encode($r->occurred_at) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$recentIncidents): ?>
                            <tr><td colspan="5" class="text-center text-muted py-5">No incidents yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card ectvs-panel mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Training overview</span>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between gap-3">
                        <span class="text-muted">Completed enrolments</span>
                        <span class="fw-semibold"><?= (int) $enrolmentsCompleted ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-3">
                        <span class="text-muted">Pending enrolments</span>
                        <span class="fw-semibold"><?= (int) $enrolmentsPending ?></span>
                    </div>
                    <div class="d-flex justify-content-between gap-3">
                        <span class="text-muted">Overdue enrolments</span>
                        <span class="fw-semibold text-danger"><?= (int) $enrolmentsOverdue ?></span>
                    </div>
                </div>

                <hr class="my-4">

                <div class="small text-muted">
                    Completed training drives incident risk reduction. Keep an eye on overdue enrolments and unclosed incident reports.
                </div>

                <div class="mt-3">
                    <div class="small text-muted mb-2">Incident distribution</div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-primary">Open: <?= (int) $openIncidents ?></span>
                        <span class="badge text-bg-success">Closed: <?= (int) $closedIncidents ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card ectvs-panel mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-envelope-exclamation me-2 text-danger"></i>Recent phishing simulations</span>
                <?= Html::a('All', ['/email-simulation/index'], ['class' => 'small']) ?>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($recentCampaigns as $rc): $cs = \app\models\SimulationCampaign::stats((int) $rc->id); ?>
                    <?= Html::a(
                        '<div class="d-flex justify-content-between"><span class="fw-medium">' . Html::encode($rc->name) . '</span>'
                        . '<span class="badge text-bg-danger">' . $cs['click_rate'] . '% clicked</span></div>'
                        . '<div class="small text-muted">' . $cs['sent'] . ' sent · ' . $cs['reported'] . ' reported</div>',
                        ['/email-simulation/results', 'id' => $rc->id],
                        ['class' => 'list-group-item list-group-item-action', 'encode' => false]
                    ) ?>
                <?php endforeach; ?>
                <?php if (!$recentCampaigns): ?>
                    <div class="list-group-item text-muted small">No campaigns sent yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

