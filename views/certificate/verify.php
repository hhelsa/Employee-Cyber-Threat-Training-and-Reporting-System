<?php
/**
 * View: Certificate Verification (public-accessible)
 */
/** @var yii\web\View $this */
/** @var app\models\Certificate|null $cert */
/** @var string $code */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Verify Certificate';
?>
<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <h1 class="h3 mb-3 text-center"><i class="bi bi-shield-check me-2 text-primary"></i>Verify Certificate</h1>
        <p class="text-muted text-center mb-4">Enter a certificate code to verify its authenticity.</p>

        <?php $form = ActiveForm::begin(['id' => 'verify-form', 'method' => 'get']); ?>
        <div class="input-group mb-3">
            <input type="text" name="code" value="<?= Html::encode($code) ?>"
                   class="form-control form-control-lg"
                   placeholder="Certificate code (e.g. ABCD1234EFGH5678)"
                   style="font-family:monospace;">
            <button class="btn btn-primary" type="submit">Verify</button>
        </div>
        <?php ActiveForm::end(); ?>

        <?php if ($code !== ''): ?>
            <?php if ($cert): ?>
                <div class="card border-success shadow-sm">
                    <div class="card-header bg-success text-white fw-semibold">
                        <i class="bi bi-check-circle me-2"></i>Certificate Verified
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-6"><div class="small text-muted">Employee</div><div class="fw-semibold"><?= Html::encode($cert->user ? $cert->user->name : '—') ?></div></div>
                            <div class="col-6"><div class="small text-muted">Module</div><div class="fw-semibold"><?= Html::encode($cert->module ? $cert->module->title : '—') ?></div></div>
                            <div class="col-6"><div class="small text-muted">Issue Date</div><div><?= Html::encode($cert->issue_date) ?></div></div>
                            <div class="col-6"><div class="small text-muted">Status</div>
                                <span class="badge <?= $cert->status === 'active' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $cert->status === 'active' ? 'Valid' : 'Revoked' ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <i class="bi bi-x-circle me-2"></i>
                    No certificate found with code <strong><?= Html::encode($code) ?></strong>. Please check and try again.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
