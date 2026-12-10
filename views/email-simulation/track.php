<?php
/**
 * Employee Cyber Threat Training and Reporting System
 * View: Phishing Simulation Track — Interactive Red-Flag Analysis
 * Change Request: UI/UX #15 — Interactive Phishing Simulations
 *
 */

/** @var yii\web\View $this */
/** @var string|null $campaignName */
/** @var array|null $reportUrl */

use yii\bootstrap5\Html;

$this->title = 'Security Alert — Phishing Simulation';
?>
<div class="row justify-content-center mt-2">
    <div class="col-md-9 col-lg-7">
        <div class="alert alert-danger border-2 shadow-sm mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-exclamation-octagon-fill fs-2 mt-1 flex-shrink-0"></i>
                <div>
                    <h4 class="alert-heading fw-bold mb-1">You clicked a suspicious link</h4>
                    <p class="mb-0">This was a <strong>simulated phishing email</strong> sent by your IT Security team.
                        No harm was done — but in a real attack, your account or data could have been compromised.</p>
                </div>
            </div>
        </div>

        <div class="card ectvs-panel mb-4">
            <div class="card-header fw-semibold py-3">
                <i class="bi bi-search text-danger me-2"></i>Red Flags You May Have Missed
            </div>
            <div class="list-group list-group-flush">
                <?php
                $flags = [
                    ['icon' => 'bi-envelope-x',   'title' => 'Sender Address Mismatch',
                     'text' => 'The email appeared to come from a trusted source (e.g. IT Support), but the actual sender domain was different or spoofed. Always check the full email address, not just the display name.'],
                    ['icon' => 'bi-alarm',         'title' => 'Urgent / Pressure Language',
                     'text' => 'Phishing emails create artificial urgency ("Act now", "Your account will be suspended in 24 hours"). Legitimate IT teams do not use high-pressure language in routine emails.'],
                    ['icon' => 'bi-link-45deg',    'title' => 'Suspicious Link URL',
                     'text' => 'Before clicking any link, hover over it to see the actual destination URL. Phishing links often use look-alike domains (e.g. mtn-support.xyz instead of mtn.co.ug).'],
                    ['icon' => 'bi-key',           'title' => 'Request for Credentials or Personal Data',
                     'text' => 'Legitimate IT staff never ask for your password, PIN, or MoMo credentials by email or link.'],
                ];
                foreach ($flags as $flag): ?>
                    <div class="list-group-item d-flex gap-3 py-3">
                        <div class="rounded-circle bg-danger bg-opacity-10 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:36px;height:36px;">
                            <i class="bi <?= $flag['icon'] ?> text-danger"></i>
                        </div>
                        <div>
                            <div class="fw-semibold mb-1"><?= $flag['title'] ?></div>
                            <div class="small text-muted"><?= $flag['text'] ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card ectvs-panel mb-4">
            <div class="card-header fw-semibold py-2">
                <i class="bi bi-lightbulb text-primary me-2"></i>What to Do Next
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <?= Html::a(
                            '<i class="bi bi-journal-bookmark me-2"></i><strong>Review Phishing Training</strong>'
                            . '<div class="small text-muted mt-1">Learn how to identify and avoid phishing attacks</div>',
                            ['/training/catalog'],
                            ['class' => 'btn btn-outline-primary d-block text-start h-100 p-3', 'encode' => false]
                        ) ?>
                    </div>
                    <div class="col-sm-6">
                        <?= Html::a(
                            '<i class="bi bi-shield-exclamation me-2"></i><strong>Report a Real Incident</strong>'
                            . '<div class="small text-muted mt-1">If you received a real phishing email, report it here</div>',
                            ['/incident/report'],
                            ['class' => 'btn btn-outline-danger d-block text-start h-100 p-3', 'encode' => false]
                        ) ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($reportUrl)): ?>
            <div class="card ectvs-panel mb-4">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small">
                        <strong>Next time, report it instead of clicking.</strong>
                        <?php if (!empty($campaignName)): ?><div class="text-muted">Simulation: <?= Html::encode($campaignName) ?></div><?php endif; ?>
                    </div>
                    <?= Html::a('<i class="bi bi-flag me-1"></i>Report this email', $reportUrl, ['class' => 'btn btn-sm btn-outline-success', 'encode' => false]) ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center text-muted small">
            <i class="bi bi-info-circle me-1"></i>
            This simulation result has been recorded. Your IT team uses this data to improve security training.
            <?= Html::a('Go to Dashboard', ['/dashboard/index'], ['class' => 'ms-2']) ?>
        </div>
    </div>
</div>
