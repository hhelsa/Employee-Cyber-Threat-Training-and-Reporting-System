<?php

/** @var yii\web\View $this */
/** @var app\models\TrainingModule $model */
/** @var app\models\QuizQuestion[] $questions */
/** @var app\models\Department[] $departments */
/** @var int[] $selectedDepartmentIds */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = $model->isNewRecord ? 'New training module' : 'Edit training module';
$this->params['breadcrumbs'][] = ['label' => 'Administration', 'url' => ['/admin/index']];
$this->params['breadcrumbs'][] = ['label' => 'Training modules', 'url' => ['/admin/training']];
$this->params['breadcrumbs'][] = $this->title;

$fileResources = $model->id ? $model->fileResources : [];
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h2 m-0"><?= Html::encode($this->title) ?></h1>
    <div class="d-flex gap-2">
        <?php if (!$model->isNewRecord && $model->status !== 'active'): ?>
            <?= Html::a('Publish', ['/admin/training-publish', 'id' => (int) $model->id], ['class' => 'btn btn-success', 'data-method' => 'post']) ?>
        <?php endif; ?>
        <?php if (!$model->isNewRecord && $model->status === 'active'): ?>
            <?= Html::a('Unpublish', ['/admin/training-unpublish', 'id' => (int) $model->id], ['class' => 'btn btn-outline-warning', 'data-method' => 'post']) ?>
            <?= Html::a('Deactivate', ['/admin/training-deactivate', 'id' => (int) $model->id], ['class' => 'btn btn-outline-danger', 'data-method' => 'post']) ?>
        <?php endif; ?>
        <?= Html::a('Back', ['/admin/training'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Module details</h2>
                <?php $form = ActiveForm::begin(['options' => ['enctype' => 'multipart/form-data']]); ?>

                <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
                <?= $form->field($model, 'description')->textarea(['rows' => 4]) ?>
                <?= $form->field($model, 'video_url')->label("Video URL(optional)")->textInput(['maxlength' => true, 'placeholder' => 'https://www.youtube.com/watch?v=...'])?>
                <div class="mb-3">
                    <label class="form-label">Training resources (images or PDF)*</label>
                    <input type="file" class="form-control" name="training_resources[]" multiple
                           accept=".pdf,.png,.jpg,.jpeg,.gif,.webp,application/pdf,image/*">
                </div>

                <?php if ($fileResources): ?>
                    <div class="mb-3">
                        <div class="form-label">Uploaded files</div>
                        <ul class="list-group list-group-flush border rounded">
                            <?php foreach ($fileResources as $r): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span class="text-break"><?= Html::encode($r->original_name ?: basename((string) $r->file_path_or_url)) ?></span>
                                    <?= Html::beginForm(['/admin/training-resource-delete', 'id' => (int) $r->id], 'post', ['class' => 'm-0']) ?>
                                    <?= Html::submitButton('Remove', ['class' => 'btn btn-sm btn-outline-danger']) ?>
                                    <?= Html::endForm() ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="row g-2">
                    <div class="col-md-6">
                        <?= $form->field($model, 'pass_score_percent')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0, 'max' => 100]) ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'expires_at')->textInput(['type' => 'date'])->hint('Optional. After this date, the module is hidden and cannot be taken.') ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Publish to departments</label>
                    <select class="form-select" name="departments[]" multiple size="6">
                        <option value="__all__" <?= !$selectedDepartmentIds ? 'selected' : '' ?>>All departments</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int) $d->id ?>" <?= in_array((int) $d->id, $selectedDepartmentIds, true) ? 'selected' : '' ?>>
                                <?= Html::encode($d->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Selecting “All departments” makes the module available to everyone.</div>
                </div>

                <div class="d-flex gap-2">
                    <?= Html::submitButton('Save module', ['class' => 'btn btn-primary']) ?>
                    <?php if (!$model->isNewRecord): ?>
                        <?= Html::a('View catalog', ['/training/catalog'], ['class' => 'btn btn-outline-secondary']) ?>
                    <?php endif; ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Multiple-choice quiz</h2>
                <?php if ($model->isNewRecord): ?>
                    <div class="alert alert-light border">Save the module first, then add questions.</div>
                <?php else: ?>
                    <p class="text-muted small mb-2">Add questions and answer options (one option per line). The “Answer” must match one of the options exactly. Every question needs an explanation (shown to learners if they miss the question).</p>

                    <form method="post" action="<?= Html::encode(\yii\helpers\Url::to(['/admin/training-quiz-add', 'moduleId' => (int) $model->id])) ?>">
                        <input type="hidden" name="<?= Html::encode(Yii::$app->request->csrfParam) ?>" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>">

                        <div class="mb-2">
                            <label class="form-label">Question</label>
                            <textarea class="form-control" name="QuizQuestion[question_text]" rows="2" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Options (one per line)</label>
                            <textarea class="form-control" name="QuizQuestion[options_text]" rows="4" required></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-8">
                                <label class="form-label">Answer</label>
                                <input class="form-control" name="QuizQuestion[answer]" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Order</label>
                                <input class="form-control" name="QuizQuestion[display_order]" type="number" step="1" value="0">
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="form-label">Explanation <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="QuizQuestion[explanation]" rows="3" required minlength="3" placeholder="Why is the correct answer right? This text is shown after a failed attempt."></textarea>
                        </div>

                        <div class="mt-3">
                            <button class="btn btn-outline-primary" type="submit">Add question</button>
                        </div>
                    </form>

                    <hr class="my-3">

                    <?php if (!$questions): ?>
                        <div class="alert alert-light border mb-0">No quiz questions yet.</div>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($questions as $q): ?>
                                <div class="list-group-item">
                                    <div class="fw-semibold"><?= Html::encode($q->question_text) ?></div>
                                    <div class="small text-muted">
                                        Answer: <?= Html::encode($q->answer) ?> · Order: <?= (int) $q->display_order ?>
                                    </div>
                                    <div class="small mt-1"><?= Html::encode($q->explanation) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
