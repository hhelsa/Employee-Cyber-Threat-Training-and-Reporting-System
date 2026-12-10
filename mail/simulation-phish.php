<?php
/**
 * Simulated phishing email (phishing simulation module).
 * The body deliberately contains red flags; the footer offers a "Report phishing" link.
 */

/** @var yii\web\View $this */
/** @var string $body plain text with the tracking link already substituted */
/** @var string $trackUrl */
/** @var string $reportUrl */
/** @var array $tpl */

use yii\helpers\Html;

$html = nl2br(Html::encode($body));
// Turn the tracking URL into a call-to-action link, as a real phishing email would.
$html = str_replace(
    Html::encode($trackUrl),
    Html::a('Click here to continue', $trackUrl, ['style' => 'color:#0b5ed7;font-weight:bold']),
    $html
);
?>
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222;max-width:600px">
    <?= $html ?>
    <hr style="border:none;border-top:1px solid #ddd;margin:24px 0 8px">
    <p style="font-size:12px;color:#888">
        Think this email is suspicious? <?= Html::a('Report phishing', $reportUrl, ['style' => 'color:#888']) ?>
    </p>
</div>
