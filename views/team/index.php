<?php

/** @var yii\web\View $this */
/** @var app\models\User[] $members */
/** @var array $enrolStats */
/** @var app\models\User $viewer */
/** @var app\models\Department[] $departments */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use app\models\User;

$this->title = 'Team overview';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex flex-column flex-grow-1 ectvs-min-h-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4 flex-shrink-0">
        <div>
            <h1 class="h2 ectvs-page-title mb-2"><?= Html::encode($this->title) ?></h1>
            <p class="text-muted mb-0">
                <?php if ($viewer->isItStaff() && !$viewer->isDepartmentHead()): ?>
                    Organisation-wide active accounts (sample list).
                <?php else: ?>
                    Members in your department with training enrolment mix.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($viewer->isItStaff()): ?>
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h5">Add user</h2>
                <?php $form = ActiveForm::begin(['action' => ['/team/create-user'], 'method' => 'post']); ?>

                <div class="row g-2">
                    <div class="col-md-6">
                        <?= $form->field(new \yii\base\DynamicModel(['firstname' => null]), 'firstname', ['options' => ['class' => 'mb-2']])
                            ->textInput(['name' => 'User[firstname]', 'required' => true, 'maxlength' => true])
                            ->label('First Name') ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field(new \yii\base\DynamicModel(['lastname' => null]), 'lastname', ['options' => ['class' => 'mb-2']])
                            ->textInput(['name' => 'User[lastname]', 'required' => true, 'maxlength' => true])
                            ->label('Last Name') ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field(new \yii\base\DynamicModel(['username' => null]), 'username', ['options' => ['class' => 'mb-2']])
                            ->textInput(['name' => 'User[username]', 'required' => true, 'maxlength' => true])
                            ->label('Username') ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field(new \yii\base\DynamicModel(['email' => null]), 'email', ['options' => ['class' => 'mb-2']])
                            ->textInput(['name' => 'User[email]', 'type' => 'email', 'required' => true, 'maxlength' => true])
                            ->label('Email') ?>
                    </div>
                     <div class="col-md-6">
                        <label class="form-label">Role</label>
                        <select class="form-select" name="User[role]" required>
                            <option value="<?= Html::encode(User::ROLE_STAFF) ?>">Staff</option>
                            <option value="<?= Html::encode(User::ROLE_IT_ADMIN) ?>">IT Admin</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="User[department_id]">
                            <option value="">—</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d->id ?>"><?= Html::encode($d->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <?= $form->field(new \yii\base\DynamicModel(['password' => null]), 'password', ['options' => ['class' => 'mb-2']])
                            ->passwordInput(['name' => 'User[password]', 'required' => true, 'minlength' => 8, 'maxlength' => true, 'autocomplete' => 'new-password'])
                            ->label('Password') ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field(new \yii\base\DynamicModel(['passwordConfirm' => null]), 'passwordConfirm', ['options' => ['class' => 'mb-2']])
                            ->passwordInput(['name' => 'User[passwordConfirm]', 'required' => true, 'minlength' => 8, 'maxlength' => true, 'autocomplete' => 'new-password'])
                            ->label('Confirm password') ?>
                    </div>
                   
                </div>

                <div class="mt-3">
                    <?= Html::submitButton('Create user', ['class' => 'btn btn-primary']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card ectvs-panel flex-grow-1 d-flex flex-column ectvs-min-h-0">
        <div class="card-header py-3">
            <i class="bi bi-people me-2 text-primary"></i> Team members
        </div>
        <div class="card-body p-0 flex-grow-1 d-flex flex-column ectvs-min-h-0">
            <div class="table-responsive flex-grow-1 ectvs-min-h-0" style="overflow: auto;">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th class="ps-4">First Name</th>
                        <th>Last Name</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Department</th>
                        <?php if ($viewer->isItStaff()): ?>
                            <th>Status</th>
                            <th class="text-end pe-3">Actions</th>
                        <?php endif; ?>
                        
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td class="ps-4 fw-medium"><?= isset($m->firstname) ? Html::encode($m->firstname) : 'N/A' ?></td>
                            <td><?= isset($m->lastname) ? Html::encode($m->lastname) : 'N/A' ?></td>
                            <td><?= isset($m->email) ? Html::encode($m->email) : 'N/A' ?></td>
                            <td><?= isset($m->username) ? Html::encode($m->username) : 'N/A' ?></td>
                            <td><?= isset($m->role) ? Html::encode(\app\models\User::roleLabel($m->role)) : 'N/A' ?></td>
                            <td><?php
                                if (isset($m->department_id)) {
                                    echo Html::encode(\app\components\Helper::getDepartmentName($m->department_id));
                                } else {
                                    echo 'N/A';
                                }
                            ?></td>
                            <?php if ($viewer->isItStaff()): ?>
                                <?php
                                $status = (string) ($m->status ?? '');
                                $badge = 'secondary';
                                $label = $status;
                                if ($status === User::STATUS_ACTIVE) {
                                    $badge = 'success';
                                    $label = 'active';
                                } elseif ($status === User::STATUS_INACTIVE) {
                                    $badge = 'secondary';
                                    $label = 'inactive';
                                } elseif ($status === User::STATUS_LOCKED) {
                                    $badge = 'warning';
                                    $label = 'locked';
                                }
                                ?>
                                <td>
                                    <span class="badge text-bg-<?= $badge ?> text-uppercase"><?= Html::encode($label) ?></span>
                                </td>
                                <td class="text-end pe-3">
                                    <?= Html::beginForm(['/team/reset-password', 'id' => (int) $m->id], 'post', ['class' => 'd-inline']) ?>
                                    <button type="submit" class="btn btn-sm btn-outline-primary"
                                            onclick="return confirm('Reset password for <?= Html::encode($m->username) ?>? A new temporary password will be generated.');">
                                        Reset
                                    </button>
                                    <?= Html::endForm() ?>

                                    <?= Html::beginForm(['/team/toggle-active', 'id' => (int) $m->id], 'post', ['class' => 'd-inline ms-1']) ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                            onclick="return confirm('Change status for <?= Html::encode($m->username) ?>?');">
                                        <?= $status === User::STATUS_INACTIVE ? 'Activate' : 'Deactivate' ?>
                                    </button>
                                    <?= Html::endForm() ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$members): ?>
                        <tr>
                            <td colspan="<?= $viewer->isItStaff() ? 8 : 6 ?>" class="text-muted text-center py-5">No team members to list.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
