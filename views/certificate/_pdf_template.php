<?php
/**
 * PDF Certificate Template — rendered by mPDF via CertificateController::actionDownload()
 * Employee Cyber Threat Training and Reporting System
 *
 * Kept to markup mPDF renders reliably: one landscape page, tables instead of flexbox,
 * and no emoji (the bundled PDF fonts have no emoji glyphs).
 */

/** @var app\models\Certificate $cert */

use yii\helpers\Url;

$verifyUrl = Url::to(['/certificate/verify', 'code' => $cert->certificate_code], true);
$issued = $cert->issue_date ? date('j F Y', strtotime((string) $cert->issue_date)) : '';
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: dejavusans, sans-serif; color: #0f172a; }
  .frame { border: 6px double #1e40af; padding: 16mm 16mm 16mm; text-align: center; }
  .header { color: #1e40af; font-size: 9.5pt; letter-spacing: 2px; font-weight: bold; }
  .seal { margin: 6mm auto 4mm; width: 22mm; height: 22mm; border: 2px solid #1e40af; border-radius: 11mm;
          color: #1e40af; font-size: 8pt; font-weight: bold; line-height: 22mm; text-align: center; }
  .title { font-size: 26pt; font-weight: bold; margin-bottom: 4mm; }
  .body { font-size: 11.5pt; color: #475569; }
  .name { font-size: 22pt; font-weight: bold; color: #1e40af; margin: 3mm 0 1mm; }
  .rule { width: 55%; border-top: 1.5px solid #1e40af; margin: 0 auto 4mm; }
  .module { font-size: 15pt; font-weight: bold; margin: 2mm 0 4mm; }
  .org { font-size: 11pt; font-weight: bold; color: #1e40af; margin-top: 9mm; }
  .dept { font-size: 9pt; color: #64748b; }
  table.footer { width: 100%; margin-top: 12mm; border-collapse: collapse; }
  table.footer td { width: 33%; text-align: center; vertical-align: top; padding: 0 4mm; }
  .label { font-size: 8.5pt; color: #94a3b8; letter-spacing: 1px; border-top: 1px solid #cbd5e1; padding-top: 1.5mm; }
  .value { font-size: 10pt; font-weight: bold; padding-top: 1mm; }
  .code { font-family: dejavusansmono, monospace; }
  .url { font-size: 7.5pt; font-weight: normal; color: #1e40af; }
</style>
</head>
<body>
<div class="frame">
    <div class="header">EMPLOYEE CYBER THREAT TRAINING AND REPORTING SYSTEM</div>
    <div class="seal">CERTIFIED</div>
    <div class="title">Certificate of Completion</div>
    <div class="body">This is to certify that</div>
    <div class="name"><?= htmlspecialchars($cert->user ? $cert->user->name : 'Employee') ?></div>
    <div class="rule"></div>
    <div class="body">has successfully completed the cybersecurity training module</div>
    <div class="module"><?= htmlspecialchars($cert->module ? $cert->module->title : 'Training Module') ?></div>
    <div class="body">and demonstrated competency in cyber threat awareness and best practices.</div>

    <div class="org">MTN MoMo Uganda</div>
    <div class="dept">IT Security Department</div>

    <table class="footer">
        <tr>
            <td><div class="label">ISSUE DATE</div><div class="value"><?= htmlspecialchars($issued) ?></div></td>
            <td><div class="label">CERTIFICATE ID</div><div class="value code"><?= htmlspecialchars($cert->certificate_code) ?></div></td>
            <td><div class="label">VERIFY AT</div><div class="value url"><?= htmlspecialchars($verifyUrl) ?></div></td>
        </tr>
    </table>
</div>
</body>
</html>
