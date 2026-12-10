<?php

/** @var yii\web\View $this */
/** @var app\models\TrainingModule $module */
/** @var app\models\QuizQuestion[] $questions */
/** @var app\models\TrainingEnrolment $enrolment */
/** @var app\models\TrainingContentAsset[] $fileResources */
/** @var bool $hasFileResources */
/** @var array|null $quizFeedback */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;

$this->title = 'Quiz: ' . $module->title;
$this->params['breadcrumbs'][] = ['label' => 'Training', 'url' => ['/training/index']];
$this->params['breadcrumbs'][] = ['label' => 'Training catalog', 'url' => ['/training/catalog']];
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-2"><?= Html::encode($this->title) ?></h1>
<div class="text-muted mb-3">Pass mark: <?= Html::encode($module->pass_score_percent) ?>% · Attempts: <?= (int) $enrolment->attempts ?></div>

<?php if (is_array($quizFeedback) && !empty($quizFeedback['items'])): ?>
    <div class="alert alert-warning border mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
                <strong>Your score:</strong> <?= Html::encode((string) ($quizFeedback['score'] ?? '')) ?>%
                (required <?= Html::encode((string) ($quizFeedback['passMark'] ?? $module->pass_score_percent)) ?>%)
            </div>
            <?= Html::a('Hide feedback', ['training/take', 'id' => (int) $module->id, 'dismiss' => 1], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
        </div>
        <p class="small mb-3 mb-md-2">Review the correct answers below, then try the quiz again.</p>
        <?php foreach ($quizFeedback['items'] as $row): ?>
            <div class="card mb-2 border-0 bg-white bg-opacity-50">
                <div class="card-body py-2 px-3">
                    <div class="fw-semibold small mb-1"><?= Html::encode($row['question_text'] ?? '') ?></div>
                    <div class="small text-muted mb-1">Your answer: <?= Html::encode($row['your_answer'] ?? '') ?></div>
                    <div class="small text-success mb-1"><strong>Correct answer:</strong> <?= Html::encode($row['correct_answer'] ?? '') ?></div>
                    <div class="small"><strong>Explanation:</strong> <?= Html::encode($row['explanation'] ?? '') ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($module->video_url): ?>
    <div class="mb-3">
        <?= Html::a('Watch awareness video', $module->video_url, ['class' => 'btn btn-sm btn-outline-primary', 'target' => '_blank', 'rel' => 'noopener noreferrer']) ?>
    </div>
<?php endif; ?>

<?php if ($hasFileResources): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">Training materials — review before the quiz</div>
        <div class="card-body">
            <p class="small text-muted mb-3">Read or download each resource. You must confirm below before you can submit your answers.</p>
            <div class="row g-3">
                <?php foreach ($fileResources as $r): ?>
                    <div class="col-md-6">
                        <div class="border rounded p-2 h-100">
                            <div class="small fw-semibold mb-2 text-break"><?= Html::encode($r->original_name ?: 'Resource') ?></div>
                            <?php if ($r->isImage()): ?>
                                <div class="mb-2">
                                    <img src="<?= Html::encode(Url::to(['/training/module-resource', 'id' => (int) $r->id, 'mode' => 'inline'])) ?>"
                                         class="img-fluid rounded border" alt="">
                                </div>
                            <?php elseif ($r->isPdf()): ?>
                                <div class="ratio ratio-4x3 mb-2 border rounded overflow-hidden bg-light">
                                    <iframe title="PDF preview"
                                            src="<?= Html::encode(Url::to(['/training/module-resource', 'id' => (int) $r->id, 'mode' => 'inline'])) ?>"></iframe>
                                </div>
                            <?php endif; ?>
                            <div>
                                <?= Html::a(
                                    '<i class="bi bi-download me-1"></i>Download',
                                    ['/training/module-resource', 'id' => (int) $r->id, 'mode' => 'download'],
                                    ['class' => 'btn btn-sm btn-outline-primary', 'encode' => false]
                                ) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php $form = ActiveForm::begin(); ?>

<div class="vstack gap-3">
    <?php foreach ($questions as $idx => $q): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="fw-semibold mb-2">
                    <?= ($idx + 1) ?>. <?= Html::encode($q->question_text) ?>
                </div>

                <?php
                $options = is_array($q->options) ? $q->options : [];
                foreach ($options as $opt) {
                    $opt = (string) $opt;
                    $id = 'q_' . (int) $q->id . '_' . md5($opt);
                    echo '<div class="form-check mb-1">';
                    echo Html::radio('answers[' . (int) $q->id . ']', false, [
                        'value' => $opt,
                        'id' => $id,
                        'class' => 'form-check-input',
                    ]);
                    echo Html::label(Html::encode($opt), $id, ['class' => 'form-check-label']);
                    echo '</div>';
                }
                ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($hasFileResources): ?>
    <div class="form-check mt-3 mb-2">
        <input class="form-check-input" type="checkbox" value="1" name="confirm_materials" id="confirm_materials" required>
        <label class="form-check-label" for="confirm_materials">
            I confirm I have reviewed the training materials above before submitting this quiz.
        </label>
    </div>
<?php endif; ?>

<div class="mt-3 d-flex gap-2 flex-wrap">
    <?= Html::submitButton('Submit quiz', ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Back', ['/training/catalog'], ['class' => 'btn btn-outline-secondary']) ?>
</div>

<?php ActiveForm::end(); ?>
