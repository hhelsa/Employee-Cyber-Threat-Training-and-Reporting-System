<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * View: thank-you page after an employee reports a simulated phishing email
 */

/** @var yii\web\View $this */
/** @var string|null $campaignName */
/** @var bool $clicked */

use yii\bootstrap5\Html;

$this->title = 'Thanks for reporting';
?>
<div class="row justify-content-center mt-2">
    <div class="col-md-9 col-lg-7">
        <div class="alert alert-success border-2 shadow-sm mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-shield-fill-check fs-2 mt-1 flex-shrink-0"></i>
                <div>
                    <h4 class="alert-heading fw-bold mb-1">Well spotted — you reported a phishing email</h4>
                    <p class="mb-0">That message was a <strong>phishing simulation</strong> from your IT Security team.
                        Reporting suspicious emails is the single most useful thing you can do to protect MoMo customers and colleagues.</p>
                </div>
            </div>
        </div>
        <?php if ($clicked): ?>
            <div class="alert alert-warning small">
                <i class="bi bi-info-circle me-1"></i>You also clicked the link in this email. Next time, report it <em>without</em> clicking.
            </div>
        <?php endif; ?>
        <div class="text-center text-muted small">
            Your report has been recorded.
            <?= Html::a('Go to Dashboard', ['/dashboard/index'], ['class' => 'ms-2']) ?>
        </div>
    </div>
</div>
