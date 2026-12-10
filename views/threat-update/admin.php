<?php
/**
 * Admin View: Manage Threat Updates
 */
/** @var yii\web\View $this */
/** @var app\models\ThreatUpdate[] $updates */

use yii\bootstrap5\Html;

$this->title = 'Manage Threat Updates';
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 ectvs-page-title mb-0"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('<i class="bi bi-plus-circle me-1"></i>New Threat Update', ['/threat-update/create'], ['class' => 'btn btn-primary', 'encode' => false]) ?>
</div>

<?php if (!$updates): ?>
    <div class="alert alert-light border">No threat updates yet. Click "New Threat Update" to create one.</div>
<?php else: ?>
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($updates as $u): ?>
                        <tr>
                            <td class="fw-medium"><?= Html::encode($u->title) ?></td>
                            <td><?= $u->department ? Html::encode($u->department->name) : '<span class="text-muted">All</span>' ?></td>
                            <td>
                                <?php
                                $badgeMap = ['draft' => 'text-bg-secondary', 'published' => 'text-bg-success', 'archived' => 'text-bg-light border'];
                                ?>
                                <span class="badge <?= $badgeMap[$u->status] ?? 'text-bg-secondary' ?>">
                                    <?= Html::encode(ucfirst($u->status)) ?>
                                </span>
                            </td>
                            <td class="text-muted small"><?= Html::encode(substr((string)$u->created_at, 0, 10)) ?></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <?= Html::a('View', ['/threat-update/view', 'id' => $u->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                                    <?php if ($u->status === 'draft'): ?>
                                        <?= Html::a('Edit', ['/threat-update/update', 'id' => $u->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                                        <?= Html::beginForm(['/threat-update/publish', 'id' => $u->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('Publish & Notify', ['class' => 'btn btn-sm btn-success', 'onclick' => 'return confirm("Publish this threat update and notify affected employees?")']) ?>
                                        <?= Html::endForm() ?>
                                    <?php elseif ($u->status === 'published'): ?>
                                        <?= Html::beginForm(['/threat-update/archive', 'id' => $u->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('Archive', ['class' => 'btn btn-sm btn-outline-warning']) ?>
                                        <?= Html::endForm() ?>
                                    <?php else: ?>
                                        <?= Html::beginForm(['/threat-update/delete', 'id' => $u->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('Delete', ['class' => 'btn btn-sm btn-outline-danger', 'onclick' => 'return confirm("Delete this threat update permanently?")']) ?>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
