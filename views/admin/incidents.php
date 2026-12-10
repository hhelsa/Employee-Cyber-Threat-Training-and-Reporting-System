<?php

/** @var yii\web\View $this */
/** @var app\models\IncidentReport[] $reports */

use yii\bootstrap5\Html;

$this->title = 'Incident Management';
$this->params['breadcrumbs'][] = $this->title;

/** @var app\models\User $u */
$u = Yii::$app->user->identity;
$canView = $u && $u->isItStaff();

$badgeFor = static function (string $status): string {
    $status = \app\models\IncidentReport::normalizeStatus($status);
    return match ($status) {
        \app\models\IncidentReport::STATUS_OPEN => 'primary',
        \app\models\IncidentReport::STATUS_CLOSED => 'success',
        default => 'secondary',
    };
};
?>

<h1 class="h2 mb-2 ectvs-page-title"><?= Html::encode($this->title) ?></h1>
<hr>
<div class="card ectvs-panel">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th class="ps-4">Reference</th>
                    <th>Reporter</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Attachments</th>
                    <th>Date reported</th>
                    <th class="text-end pe-4">View</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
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
                        <?php $normalized = \app\models\IncidentReport::normalizeStatus((string) $r->status); ?>
                        <td>
                            <span class="badge text-bg-<?= $badgeFor((string) $r->status) ?> text-uppercase">
                                <?= Html::encode($normalized) ?>
                            </span>
                        </td>
                        <td>
                            <?php $attCount = (int) count($r->attachments); ?>
                            <?php if ($attCount > 0): ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                        <?= $attCount ?> file<?= $attCount === 1 ? '' : 's' ?>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" style="min-width: 22rem;">
                                        <?php foreach ($r->attachments as $a): ?>
                                            <li>
                                                <?= Html::a(
                                                    '<div class="d-flex align-items-start justify-content-between gap-2">' .
                                                    '<div class="min-w-0">' .
                                                    '<div class="fw-medium text-truncate">' . Html::encode($a->original_name) . '</div>' .
                                                    '<div class="small text-muted">' . Html::encode($a->created_at) . '</div>' .
                                                    '</div>' .
                                                    '<div class="text-muted"><i class="bi bi-download"></i></div>' .
                                                    '</div>',
                                                    ['/incident/attachment-download', 'id' => $a->id],
                                                    ['class' => 'dropdown-item', 'encode' => false]
                                                ) ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= (Yii::$app->formatter->asDateTime($r->occurred_at)) ?></td>
                        <td class="text-end pe-4">
                            <?php if ($canView): ?>
                                <?= Html::a(
                                    '<i class="bi bi-eye"></i>',
                                    ['/incident/view', 'id' => $r->id],
                                    ['class' => 'btn btn-sm btn-outline-primary', 'encode' => false, 'title' => 'View incident']
                                ) ?>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No incidents yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
