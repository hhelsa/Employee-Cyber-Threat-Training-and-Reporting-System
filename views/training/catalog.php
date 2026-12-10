<?php

/** @var yii\web\View $this */
/** @var app\models\TrainingModule[] $modules */
/** @var array<int, app\models\TrainingEnrolment> $enrolmentsByModuleId */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Training catalog';
$this->params['breadcrumbs'][] = ['label' => 'Training', 'url' => ['/training/index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-3"><?= Html::encode($this->title) ?></h1>
<p class="text-muted">Browse available training modules. Download materials before you start the quiz.</p>

<?php if (!$modules): ?>
    <div class="alert alert-light border">No active modules available.</div>
<?php else: ?>
    <div class="table-responsive border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Module</th>
                    <th scope="col" class="text-nowrap">Resources</th>
                    <th scope="col" class="d-none d-md-table-cell">Details</th>
                    <th scope="col" class="text-end text-nowrap">Quiz</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($modules as $m): ?>
                    <?php $e = $enrolmentsByModuleId[$m->id] ?? null; ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= Html::encode($m->title) ?></div>
                            <?php if ($m->description): ?>
                                <div class="small text-muted"><?= Html::encode($m->description) ?></div>
                            <?php endif; ?>
                            <?php if ($m->video_url): ?>
                                <div class="small mt-1">
                                    <?= Html::a('Watch awareness video', $m->video_url, ['target' => '_blank', 'rel' => 'noopener noreferrer']) ?>
                                </div>
                            <?php endif; ?>
                            <div class="small text-muted mt-1 d-md-none">
                                Pass: <?= Html::encode($m->pass_score_percent) ?>%
                                <?php if ($e): ?>
                                    · <?= Html::encode($e->status) ?>
                                <?php endif; ?>
                                <?php if ($m->expires_at): ?>
                                    · Expires <?= Html::encode($m->expires_at) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($m->fileResources): ?>
                                <ul class="list-unstyled mb-0 small">
                                    <?php foreach ($m->fileResources as $res): ?>
                                        <li class="mb-1">
                                            <?= Html::a(
                                                '<i class="bi bi-download me-1"></i>' . Html::encode($res->original_name ?: 'File'),
                                                Url::to(['/training/module-resource', 'id' => (int) $res->id, 'mode' => 'download']),
                                                ['class' => 'btn btn-sm btn-outline-primary text-start', 'encode' => false, 'title' => 'Download']
                                            ) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted small">None</span>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell small text-muted">
                            Pass mark: <?= Html::encode($m->pass_score_percent) ?>%
                            <?php if ($e): ?>
                                <br>Your status: <?= Html::encode($e->status) ?>
                            <?php endif; ?>
                            <?php if ($m->expires_at): ?>
                                <br><span class="text-nowrap">Expires: <?= Html::encode($m->expires_at) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($m->expires_at): ?>
                                <span class="badge rounded-pill text-bg-light border d-none d-lg-inline-block me-1 mb-1">
                                    Expires: <?= Html::encode($m->expires_at) ?>
                                </span>
                            <?php endif; ?>
                            <?= Html::a('Take quiz', ['/training/take', 'id' => $m->id], ['class' => 'btn btn-sm btn-primary']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
