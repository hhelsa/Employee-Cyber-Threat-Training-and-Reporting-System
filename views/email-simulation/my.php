<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * Employee View: my phishing simulation history
 */

/** @var yii\web\View $this */
/** @var app\models\SimulationResult[] $results */

use yii\bootstrap5\Html;

$this->title = 'Phishing Tests';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="mb-4">
    <h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="text-muted mb-0">IT Security regularly sends simulated phishing emails. If an email looks suspicious, report it —
        don't click. Received one that looks off? Report it here.</p>
</div>

<?php if (!$results): ?>
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-shield-check fs-1 text-muted d-block mb-3"></i>
            <h5 class="text-muted">No phishing tests received yet</h5>
        </div>
    </div>
<?php else: ?>
    <div class="card ectvs-panel">
        <div class="list-group list-group-flush">
            <?php foreach ($results as $r): $tpl = $r->campaign->getTemplateDef(); ?>
                <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-3 py-3">
                    <div>
                        <div class="fw-semibold"><?= Html::encode($tpl['subject']) ?></div>
                        <div class="small text-muted">
                            From <?= Html::encode($tpl['sender_name']) ?> &lt;<?= Html::encode($tpl['sender_email']) ?>&gt;
                            · Received <?= Html::encode(substr((string) $r->sent_at, 0, 16)) ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge <?= $r->getOutcomeBadge() ?>"><?= Html::encode($r->getOutcome()) ?></span>
                        <?php if (!$r->self_reported): ?>
                            <?= Html::beginForm(['/email-simulation/report-mine', 'id' => $r->id], 'post', ['class' => 'd-inline']) ?>
                            <?= Html::submitButton('<i class="bi bi-flag me-1"></i>Report as phishing', ['class' => 'btn btn-sm btn-outline-danger', 'encode' => false]) ?>
                            <?= Html::endForm() ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
