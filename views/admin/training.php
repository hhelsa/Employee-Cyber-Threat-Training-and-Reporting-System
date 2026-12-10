<?php

/** @var yii\web\View $this */
/** @var app\models\TrainingModule[] $modules */

use yii\bootstrap5\Html;

$this->title = 'Training modules';
$this->params['breadcrumbs'][] = ['label' => 'Administration', 'url' => ['/admin/index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h2 m-0"><?= Html::encode($this->title) ?></h1>
    <div class="d-flex gap-2">
        <?= Html::a('New module', ['/admin/training-edit'], ['class' => 'btn btn-primary']) ?>
    </div>
</div>

<?php if (!$modules): ?>
    <div class="alert alert-light border">No modules yet.</div>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($modules as $m): ?>
            <div class="list-group-item d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <div class="fw-semibold"><?= Html::encode($m->title) ?></div>
                    <div class="small text-muted">
                        Status: <?= Html::encode($m->status) ?>
                        · Pass: <?= Html::encode($m->pass_score_percent) ?>%
                        <?php if ($m->expires_at): ?>
                            · Expires: <?= Html::encode($m->expires_at) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <?= Html::a('Edit', ['/admin/training-edit', 'id' => $m->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php if ($m->status !== 'active'): ?>
                        <?= Html::a('Publish', ['/admin/training-publish', 'id' => $m->id], ['class' => 'btn btn-sm btn-success', 'data-method' => 'post']) ?>
                    <?php else: ?>
                        <?= Html::a('Unpublish', ['/admin/training-unpublish', 'id' => $m->id], ['class' => 'btn btn-sm btn-outline-warning', 'data-method' => 'post']) ?>
                        <?= Html::a('Deactivate', ['/admin/training-deactivate', 'id' => $m->id], ['class' => 'btn btn-sm btn-outline-danger', 'data-method' => 'post']) ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

