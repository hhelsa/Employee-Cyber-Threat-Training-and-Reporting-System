<?php

/** @var yii\web\View $this */
/** @var app\models\Department $model */
/** @var app\models\Department[] $departments */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Departments';
$this->params['breadcrumbs'][] = ['label' => 'Administration', 'url' => ['/admin/index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h2 m-0"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('Back', ['/admin/index'], ['class' => 'btn btn-outline-secondary']) ?>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Add department</h2>
                <?php $form = ActiveForm::begin(['action' => ['/admin/departments'], 'method' => 'post']); ?>

                <?= $form->field($model, 'name')->textInput(['maxlength' => true, 'required' => true]) ?>
                <?= $form->field($model, 'code')->textInput(['maxlength' => true])->hint('Optional short code, e.g. IT, HR') ?>

                <div class="d-flex gap-2">
                    <?= Html::submitButton('Save department', ['class' => 'btn btn-primary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Existing departments</h2>
                <?php if (!$departments): ?>
                    <div class="alert alert-light border mb-0">No departments yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Code</th>
                                <th class="text-muted">Created</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($departments as $d): ?>
                                <tr>
                                    <td class="fw-medium"><?= Html::encode($d->name) ?></td>
                                    <td><?= Html::encode($d->code ?: '—') ?></td>
                                    <td class="text-muted small"><?= Html::encode($d->created_at ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

