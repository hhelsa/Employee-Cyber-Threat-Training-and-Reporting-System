<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * View: Cyber Threat Updates (Employee feed)
 * Change Request: #2 (Threat Updates Module) + UI/UX #11 (Threat Alert Feed)
 */

/** @var yii\web\View $this */
/** @var app\models\ThreatUpdate[] $updates */

use yii\bootstrap5\Html;

$this->title = 'Cyber Threat Updates';
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 ectvs-page-title mb-1"><?= Html::encode($this->title) ?></h1>
<p class="text-muted mb-4">Stay informed about the latest cybersecurity threats affecting MTN MoMo Uganda.</p>

<?php if (!$updates): ?>
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-shield-check fs-1 text-success d-block mb-3"></i>
            <h5 class="text-muted">No active threat updates</h5>
            <p class="text-muted">Your IT team will post alerts here when new threats are detected.</p>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($updates as $u): ?>
            <div class="card border-0 shadow-sm" style="border-left:4px solid #ef4444!important;">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:44px;height:44px;">
                            <i class="bi bi-exclamation-triangle-fill text-danger"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                                <h5 class="mb-0 fw-semibold"><?= Html::encode($u->title) ?></h5>
                                <span class="small text-muted"><?= Html::encode(substr((string)$u->created_at, 0, 10)) ?></span>
                            </div>
                            <?php if ($u->department): ?>
                                <span class="badge text-bg-light border mb-2">
                                    <i class="bi bi-diagram-3 me-1"></i><?= Html::encode($u->department->name) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge text-bg-warning text-dark mb-2">All Departments</span>
                            <?php endif; ?>
                            <p class="text-muted mb-2"><?= Html::encode(mb_substr($u->description, 0, 200)) ?><?= mb_strlen($u->description) > 200 ? '…' : '' ?></p>
                            <div class="d-flex gap-2 flex-wrap">
                                <?= Html::a('Read Full Alert', ['/threat-update/view', 'id' => $u->id], ['class' => 'btn btn-sm btn-outline-danger']) ?>
                                <?php if ($u->trainingModule): ?>
                                    <?= Html::a(
                                        '<i class="bi bi-journal-bookmark me-1"></i>Related Training',
                                        ['/training/take', 'id' => $u->training_module_id],
                                        ['class' => 'btn btn-sm btn-outline-primary', 'encode' => false]
                                    ) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
