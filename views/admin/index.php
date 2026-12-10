<?php

/** @var yii\web\View $this */
/** @var int $openIncidents */
/** @var int $totalUsers */
/** @var int $trainingRows */

use yii\bootstrap5\Html;

$this->title = 'Administration';
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-4"><?= Html::encode($this->title) ?></h1>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="dashboard-stat">
            <div class="label">Open incidents</div>
            <div class="value"><?= (int) $openIncidents ?></div>
            <?= Html::a('Manage queue', ['/admin/incidents'], ['class' => 'small']) ?>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-stat">
            <div class="label">Active accounts</div>
            <div class="value"><?= (int) $totalUsers ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-stat">
            <div class="label">Completed training rows</div>
            <div class="value"><?= (int) $trainingRows ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="h5">Incidents &amp; alerts</h2>
                <p class="text-muted small">Assign owners, update status, and close the loop with employees.</p>
                <?= Html::a('Incident queue', ['/admin/incidents'], ['class' => 'btn btn-outline-primary']) ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="h5">Content &amp; users</h2>
                <p class="text-muted small">Create and publish training modules, add multiple-choice quizzes, and monitor completion outcomes.</p>
                <div class="d-flex gap-2 flex-wrap">
                    <?= Html::a('Training modules', ['/admin/training'], ['class' => 'btn btn-outline-primary']) ?>
                    <?= Html::a('New module', ['/admin/training-edit'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>
            </div>
        </div>
    </div>
</div>
