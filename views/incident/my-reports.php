<?php

/** @var yii\web\View $this */
/** @var app\models\IncidentReport[] $reports */

use app\components\Helper;
use yii\bootstrap5\Html;

$this->title = 'My incidents';
$this->params['breadcrumbs'][] = $this->title;
?>

<style>
    #main-div {
        background-color:#fff! important;
    }
</style>


<div id="main-div">

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4" id="incident-header">
    <div>
        <h1 class="h2 ectvs-page-title mb-2"><?= Html::encode($this->title) ?></h1>
        <p class="text-muted mb-0">Reports you have submitted. You will be notified when IT updates the status.</p>
    </div>
    <?= Html::a('<i class="bi bi-shield-exclamation me-1"></i>Report Incident', ['/incident/report'], ['class' => 'btn btn-danger', 'encode' => false]) ?>
</div>

<div class="card ectvs-panel">
    <div class="card-body p-0">
        <div class="table-responsive ectvs-table-wrap border-0">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th class="ps-4">Reference</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Date reported</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td class="ps-4 fw-semibold"><?= Html::encode($r->reference_number) ?></td>
                        <td><?= Html::encode($r->category) ?></td>
                        <td>
                            <?php
                            $norm = \app\models\IncidentReport::normalizeStatus((string) $r->status);
                            $badge = $norm === \app\models\IncidentReport::STATUS_CLOSED ? 'success' : 'primary';
                            ?>
                            <div class="d-flex flex-column">
                                <div>
                                    <span class="badge rounded-pill text-bg-<?= $badge ?> text-uppercase"><?= Html::encode($norm) ?></span>
                                </div>
                               
                            </div>
                        </td>
                        <td class="text-muted small"><?= Html::encode($r->occurred_at) ?></td>
                        <td class="text-end pe-3">
                            <?= Html::a('View', ['/incident/view', 'id' => $r->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                            <?php if (\app\models\IncidentReport::normalizeStatus((string) $r->status) === \app\models\IncidentReport::STATUS_OPEN): ?>
                                <?= Html::a('Edit', ['/incident/update', 'id' => $r->id], ['class' => 'btn btn-sm btn-outline-secondary ms-1']) ?>
                            <?php endif; ?>
                        </td>
                        
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            <i class="bi bi-inbox d-block fs-1 mb-2 opacity-50"></i>
                            You have not submitted any incidents yet.
                            <?= Html::a('Report an incident', ['/incident/report'], ['class' => 'alert-link']) ?>.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>
