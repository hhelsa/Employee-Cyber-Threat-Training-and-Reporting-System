<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * Admin View: Phishing simulation campaign results
 */

/** @var yii\web\View $this */
/** @var app\models\SimulationCampaign $model */
/** @var array $stats */
/** @var array $departmentStats */
/** @var app\models\SimulationResult[] $results */
/** @var int $recipientCount */

use app\models\SimulationCampaign;
use yii\bootstrap5\Html;

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Phishing Simulations', 'url' => ['/email-simulation/index']];
$this->params['breadcrumbs'][] = 'Results';
$tpl = $model->getTemplateDef();
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">
            <span class="badge <?= SimulationCampaign::statusBadge($model->status) ?>"><?= Html::encode(ucfirst($model->status)) ?></span>
            · <?= Html::encode($tpl['label']) ?>
            · Departments: <?= Html::encode(implode(', ', array_map(fn($d) => $d->name, $model->departments)) ?: '—') ?>
            · <?= $model->sent_at ? 'Sent ' . Html::encode(substr((string) $model->sent_at, 0, 16)) : 'Send time ' . Html::encode(substr((string) $model->send_at, 0, 16)) ?>
        </p>
    </div>
    <?php if ($model->status === SimulationCampaign::STATUS_SCHEDULED): ?>
        <div class="d-flex gap-2">
            <?= Html::a('Edit', ['/email-simulation/update', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
            <?= Html::beginForm(['/email-simulation/cancel', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('Cancel', ['class' => 'btn btn-outline-danger', 'onclick' => 'return confirm("Cancel this campaign?")']) ?>
            <?= Html::endForm() ?>
            <?= Html::beginForm(['/email-simulation/send', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('<i class="bi bi-send me-1"></i>Send now to ' . (int) $recipientCount . ' recipient(s)', ['class' => 'btn btn-success', 'encode' => false, 'onclick' => 'return confirm("Send this simulated phishing email now?")']) ?>
            <?= Html::endForm() ?>
        </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Sent', $stats['sent'], 'bi-envelope-paper', 'primary', $recipientCount . ' targeted'],
        ['Clicked', $stats['clicked'], 'bi-cursor', 'danger', 'Opened the phishing link'],
        ['Click rate', $stats['click_rate'] . '%', 'bi-percent', 'warning', 'Lower is better'],
        ['Self-reported', $stats['reported'], 'bi-flag', 'success', $stats['report_rate'] . '% reported it'],
    ] as [$label, $value, $icon, $color, $hint]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card ectvs-stat-card h-100">
                <div class="card-body d-flex align-items-start gap-3">
                    <div class="ectvs-stat-icon bg-<?= $color ?> bg-opacity-10 text-<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
                    <div>
                        <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing:0.06em;"><?= Html::encode($label) ?></div>
                        <div class="ectvs-stat-value"><?= Html::encode((string) $value) ?></div>
                        <div class="small text-muted"><?= Html::encode($hint) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card ectvs-panel mb-4">
            <div class="card-header fw-semibold py-3"><i class="bi bi-diagram-3 me-2 text-primary"></i>By department</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-3">Department</th><th class="text-end">Sent</th><th class="text-end">Clicked</th><th class="text-end">Reported</th><th class="pe-3" style="width:30%">Click rate</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($departmentStats as $d): ?>
                        <tr>
                            <td class="ps-3 fw-medium"><?= Html::encode($d['department']) ?></td>
                            <td class="text-end"><?= $d['sent'] ?></td>
                            <td class="text-end"><?= $d['clicked'] ?></td>
                            <td class="text-end"><?= $d['reported'] ?></td>
                            <td class="pe-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-danger" style="width:<?= $d['click_rate'] ?>%"></div></div>
                                    <span class="small text-muted"><?= $d['click_rate'] ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$departmentStats): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No results yet — send the campaign first.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card ectvs-panel">
            <div class="card-header fw-semibold py-3"><i class="bi bi-envelope me-2 text-primary"></i>Email sent</div>
            <div class="card-body small">
                <div><span class="text-muted">From:</span> <?= Html::encode($tpl['sender_name']) ?> &lt;<?= Html::encode($tpl['sender_email']) ?>&gt;</div>
                <div class="mb-2"><span class="text-muted">Subject:</span> <strong><?= Html::encode($tpl['subject']) ?></strong></div>
                <div class="border rounded p-3 bg-light" style="white-space:pre-wrap"><?= Html::encode(strtr($tpl['body'], ['{name}' => '[employee name]', '{link}' => '[unique tracking link]'])) ?></div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card ectvs-panel">
            <div class="card-header fw-semibold py-3"><i class="bi bi-people me-2 text-primary"></i>Recipients</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-3">Employee</th><th>Department</th><th>Outcome</th><th class="pe-3">Clicked at</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($results as $r): ?>
                        <tr>
                            <td class="ps-3">
                                <div class="fw-medium"><?= Html::encode($r->user->name ?? '—') ?></div>
                                <div class="small text-muted"><?= Html::encode($r->user->email ?? '') ?></div>
                            </td>
                            <td class="small"><?= Html::encode($r->user->department->name ?? '—') ?></td>
                            <td><span class="badge <?= $r->getOutcomeBadge() ?>"><?= Html::encode($r->getOutcome()) ?></span></td>
                            <td class="pe-3 small text-muted"><?= Html::encode($r->clicked_at ? substr((string) $r->clicked_at, 0, 16) : '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$results): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Nobody has received this campaign yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
