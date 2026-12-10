<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * View: Training Dashboard (Learning Cards)
 * Change Request: UI/UX #1, #2, #3 — Learning Dashboard, Path, Progress Bar
 *
 * INSTRUCTIONS: Replace views/training/index.php with this file.
 */

/** @var yii\web\View $this */
/** @var app\models\TrainingEnrolment[] $enrolments */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'My Training';
$this->params['breadcrumbs'][] = $this->title;

$total     = count($enrolments);
$completed = count(array_filter($enrolments, fn($e) => $e->status === 'completed'));
$overallPct = $total > 0 ? round(($completed / $total) * 100) : 0;

$currentIndex = 0;
foreach ($enrolments as $i => $e) {
    if ($e->status !== 'completed') { $currentIndex = $i; break; }
}
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">Complete assigned training to earn your cybersecurity certificates.</p>
    </div>
    <?= Html::a('<i class="bi bi-grid me-1"></i>Browse Catalog', ['/training/catalog'], ['class' => 'btn btn-outline-primary btn-sm', 'encode' => false]) ?>
</div>

<?php if (!$enrolments): ?>
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
            <h5 class="text-muted">No training modules assigned yet</h5>
            <p class="text-muted">When IT publishes department training, it will appear here.</p>
        </div>
    </div>
<?php else: ?>

<!-- Overall Progress Bar -->
<div class="card ectvs-panel mb-4">
    <div class="card-body py-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-semibold small">Cyber Threat Awareness Program</span>
            <span class="badge rounded-pill text-bg-primary"><?= $overallPct ?>% Complete</span>
        </div>
        <div class="progress" style="height:10px;border-radius:999px;">
            <div class="progress-bar bg-primary" style="width:<?= $overallPct ?>%"
                 aria-valuenow="<?= $overallPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="small text-muted mt-2"><?= $completed ?> of <?= $total ?> modules completed</div>
    </div>
</div>

<!-- Learning Path -->
<div class="card ectvs-panel mb-4">
    <div class="card-header fw-semibold py-2">
        <i class="bi bi-signpost-split text-primary me-2"></i>Learning Path
    </div>
    <div class="card-body py-3">
        <div class="d-flex align-items-center flex-nowrap overflow-auto pb-1" style="gap:0;">
            <?php foreach ($enrolments as $i => $e): ?>
                <?php
                $done = $e->status === 'completed';
                $cur  = $i === $currentIndex;
                $cls  = $done ? 'bg-success text-white' : ($cur ? 'bg-primary text-white' : 'bg-light text-muted border');
                ?>
                <div class="d-flex flex-column align-items-center" style="min-width:90px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold <?= $cls ?>"
                         style="width:44px;height:44px;font-size:14px;flex-shrink:0;">
                        <?= $done ? '<i class="bi bi-check-lg"></i>' : ($i+1) ?>
                    </div>
                    <div class="text-center mt-1 text-truncate" style="max-width:80px;font-size:11px;">
                        <?= Html::encode(mb_substr($e->module ? $e->module->title : 'Module', 0, 18)) ?>
                    </div>
                </div>
                <?php if ($i < count($enrolments)-1): ?>
                    <div class="border-top border-2 flex-grow-0 <?= $done ? 'border-success' : 'border-secondary border-opacity-25' ?>"
                         style="min-width:24px;margin-top:-20px;"></div>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="d-flex flex-column align-items-center" style="min-width:90px;">
                <div class="rounded-circle d-flex align-items-center justify-content-center <?= $completed===$total ? 'bg-warning text-white' : 'bg-light text-muted border' ?>"
                     style="width:44px;height:44px;font-size:14px;flex-shrink:0;">
                    <i class="bi bi-patch-check"></i>
                </div>
                <div class="text-center mt-1" style="font-size:11px;">Certificate</div>
            </div>
        </div>
    </div>
</div>

<!-- Training Cards -->
<div class="row g-3">
    <?php foreach ($enrolments as $e): ?>
        <?php
        $m = $e->module;
        if (!$m) continue;
        $isCompleted = $e->status === 'completed';
        $isOverdue   = !$isCompleted && $e->due_at && strtotime($e->due_at) < time();
        $progressPct = $isCompleted ? 100 : ($e->attempts > 0 ? min(90, (int)($e->score ?? 0)) : 0);
        $statusBadge = match(true) {
            $isCompleted    => ['class' => 'text-bg-success',   'label' => 'Completed'],
            $isOverdue      => ['class' => 'text-bg-danger',    'label' => 'Overdue'],
            $e->attempts > 0 => ['class' => 'text-bg-primary', 'label' => 'In Progress'],
            default         => ['class' => 'text-bg-secondary', 'label' => 'Not Started'],
        };
        $btnLabel = $isCompleted ? 'Review' : ($e->attempts > 0 ? 'Continue Learning' : 'Start');
        $btnClass = $isCompleted ? 'btn-outline-success' : 'btn-primary';
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0 ectvs-training-card">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <span class="badge <?= $statusBadge['class'] ?>"><?= $statusBadge['label'] ?></span>
                    <?php if ($m->estimated_duration_minutes): ?>
                        <span class="small text-muted"><i class="bi bi-clock me-1"></i><?= (int)$m->estimated_duration_minutes ?> min</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <h5 class="card-title fw-semibold mb-1"><?= Html::encode($m->title) ?></h5>
                    <?php if ($m->description): ?>
                        <p class="card-text small text-muted mb-3"><?= Html::encode(mb_substr($m->description, 0, 100)) ?>…</p>
                    <?php endif; ?>
                    <div class="mb-1">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Progress</span><span><?= $progressPct ?>%</span>
                        </div>
                        <div class="progress" style="height:6px;border-radius:999px;">
                            <div class="progress-bar <?= $isCompleted ? 'bg-success' : 'bg-primary' ?>"
                                 style="width:<?= $progressPct ?>%"></div>
                        </div>
                    </div>
                    <?php if ($e->score !== null): ?>
                        <div class="small text-muted mt-2">
                            Best score: <strong><?= Html::encode($e->score) ?>%</strong>
                            · Pass: <?= Html::encode($m->pass_score_percent) ?>%
                        </div>
                    <?php endif; ?>
                    <?php if ($e->due_at): ?>
                        <div class="small <?= $isOverdue ? 'text-danger fw-semibold' : 'text-muted' ?> mt-1">
                            <i class="bi bi-calendar-event me-1"></i>Due: <?= Html::encode($e->due_at) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white border-0 pb-3">
                    <?= Html::a($btnLabel, ['/training/take', 'id' => $m->id], ['class' => 'btn '.$btnClass.' w-100 btn-sm']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>
