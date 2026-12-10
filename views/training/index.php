<?php

/** @var yii\web\View $this */
/** @var app\models\TrainingEnrolment[] $enrolments */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Training';
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-3"><?= Html::encode($this->title) ?></h1>
<p class="text-muted">Complete videos and assessments for each assigned module. Completion is recorded when video progress reaches the end and any quiz passes.</p>

<div class="d-flex gap-2 mb-3 flex-wrap">
    <?= Html::a('Available modules', ['/training/catalog'], ['class' => 'btn btn-outline-primary btn-sm']) ?>
</div>

<?php if (!$enrolments): ?>
    <div class="alert alert-light border">You have no enrolments yet.</div>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($enrolments as $e): ?>
            <div class="list-group-item d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <div class="fw-semibold"><?= Html::encode($e->module ? $e->module->title : 'Module') ?></div>
                    <div class="small text-muted">
                        Status: <?= Html::encode($e->status) ?>
                        <?php if ($e->attempts): ?>
                            · Attempts: <?= (int) $e->attempts ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($e->module && $e->module->video_url): ?>
                        <div class="small mt-1">
                            <?= Html::a('Watch awareness video', $e->module->video_url, ['target' => '_blank', 'rel' => 'noopener noreferrer']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($e->module && $e->module->fileResources): ?>
                        <div class="small mt-2">
                            <span class="text-muted d-block mb-1">Training resources</span>
                            <ul class="mb-0 ps-3">
                                <?php foreach ($e->module->fileResources as $res): ?>
                                    <li class="mb-1">
                                        <?= Html::a(
                                            Html::encode($res->original_name ?: 'Download'),
                                            Url::to(['/training/module-resource', 'id' => (int) $res->id, 'mode' => 'download']),
                                            ['class' => 'text-decoration-none']
                                        ) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge rounded-pill text-bg-primary"><?= $e->score !== null ? Html::encode($e->score) . '%' : 'Not graded' ?></span>
                    <?php if ($e->module): ?>
                        <?= Html::a('Take quiz', ['/training/take', 'id' => $e->module->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
