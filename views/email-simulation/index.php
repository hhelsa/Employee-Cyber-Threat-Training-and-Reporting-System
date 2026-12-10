<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * Admin View: Phishing simulation campaigns
 */

/** @var yii\web\View $this */
/** @var app\models\SimulationCampaign[] $campaigns */
/** @var array<int, array> $stats */
/** @var array $overall */

use app\models\SimulationCampaign;
use yii\bootstrap5\Html;

$this->title = 'Phishing Simulations';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">Send simulated phishing emails to departments and measure who clicks and who reports.</p>
    </div>
    <?= Html::a('<i class="bi bi-plus-circle me-1"></i>New campaign', ['/email-simulation/create'], ['class' => 'btn btn-primary', 'encode' => false]) ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Emails sent', $overall['sent'], 'bi-envelope-paper', 'primary', 'Across all campaigns'],
        ['Clicked', $overall['clicked'], 'bi-cursor', 'danger', $overall['click_rate'] . '% click rate'],
        ['Reported', $overall['reported'], 'bi-flag', 'success', $overall['report_rate'] . '% report rate'],
        ['Campaigns', count($campaigns), 'bi-collection', 'dark', 'Created so far'],
    ] as [$label, $value, $icon, $color, $hint]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card ectvs-stat-card h-100">
                <div class="card-body d-flex align-items-start gap-3">
                    <div class="ectvs-stat-icon bg-<?= $color ?> bg-opacity-10 text-<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
                    <div>
                        <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing:0.06em;"><?= Html::encode($label) ?></div>
                        <div class="ectvs-stat-value"><?= (int) $value ?></div>
                        <div class="small text-muted"><?= Html::encode($hint) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (!$campaigns): ?>
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-envelope-exclamation fs-1 text-muted d-block mb-3"></i>
            <h5 class="text-muted">No campaigns yet</h5>
            <p class="text-muted">Create your first phishing simulation to test staff awareness.</p>
        </div>
    </div>
<?php else: ?>
    <div class="card ectvs-panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Campaign</th>
                        <th>Departments</th>
                        <th>Send time</th>
                        <th>Status</th>
                        <th class="text-end">Sent</th>
                        <th class="text-end">Clicked</th>
                        <th class="text-end">Reported</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($campaigns as $c): $s = $stats[$c->id]; ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-medium"><?= Html::encode($c->name) ?></div>
                            <div class="small text-muted"><?= Html::encode($c->getTemplateDef()['label']) ?></div>
                        </td>
                        <td class="small"><?= Html::encode(implode(', ', array_map(fn($d) => $d->name, $c->departments)) ?: '—') ?></td>
                        <td class="small text-muted"><?= Html::encode(substr((string) $c->send_at, 0, 16)) ?></td>
                        <td><span class="badge <?= SimulationCampaign::statusBadge($c->status) ?>"><?= Html::encode(ucfirst($c->status)) ?></span></td>
                        <td class="text-end"><?= $s['sent'] ?></td>
                        <td class="text-end"><?= $s['clicked'] ?> <span class="small text-muted">(<?= $s['click_rate'] ?>%)</span></td>
                        <td class="text-end"><?= $s['reported'] ?></td>
                        <td class="text-end pe-4">
                            <div class="d-flex gap-1 justify-content-end">
                                <?= Html::a('Results', ['/email-simulation/results', 'id' => $c->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                                <?php if ($c->status === SimulationCampaign::STATUS_SCHEDULED): ?>
                                    <?= Html::beginForm(['/email-simulation/send', 'id' => $c->id], 'post', ['class' => 'd-inline']) ?>
                                    <?= Html::submitButton('Send now', ['class' => 'btn btn-sm btn-success', 'onclick' => 'return confirm("Send this simulated phishing email now?")']) ?>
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
