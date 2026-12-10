<?php
/**
 * PDF Certificate Template — rendered by mPDF via CertificateController::actionDownload()
 * Employee Cyber Threat Training and Reporting System
 */

/** @var app\models\Certificate $cert */
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { margin: 15mm; size: A4 landscape; }
  body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #fff; }
  .cert-outer {
      border: 8px double #1e40af;
      border-radius: 12px;
      padding: 30px 40px;
      min-height: 160mm;
      text-align: center;
      position: relative;
  }
  .cert-header { color: #1e40af; font-size: 11pt; text-transform: uppercase; letter-spacing: 3px; font-weight: bold; margin-bottom: 4mm; }
  .cert-logo { font-size: 48pt; margin-bottom: 4mm; color: #1e40af; }
  .cert-title { font-size: 28pt; font-weight: bold; color: #0f172a; margin-bottom: 6mm; }
  .cert-body { font-size: 13pt; color: #475569; margin-bottom: 4mm; }
  .cert-name { font-size: 22pt; font-weight: bold; color: #1e40af; border-bottom: 2px solid #1e40af; display: inline-block; padding-bottom: 2mm; margin: 3mm 0 5mm; }
  .cert-module { font-size: 16pt; font-weight: bold; color: #0f172a; margin-bottom: 8mm; }
  .cert-meta { font-size: 10pt; color: #94a3b8; margin-top: 8mm; }
  .cert-code { font-family: 'Courier New', monospace; font-size: 9pt; color: #64748b; }
  .cert-footer { position: absolute; bottom: 15mm; left: 40px; right: 40px; display: flex; justify-content: space-between; }
  .cert-footer-item { text-align: center; }
  .cert-footer-label { font-size: 9pt; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
  .cert-footer-value { font-size: 10pt; color: #0f172a; font-weight: bold; border-top: 1px solid #cbd5e1; padding-top: 2mm; margin-top: 1mm; }
  .org-name { font-size: 11pt; font-weight: bold; color: #1e40af; }
</style>
</head>
<body>
<div class="cert-outer">
    <div class="cert-header">Employee Cyber Threat Training and Reporting System</div>
    <div class="cert-logo">🛡</div>
    <div class="cert-title">Certificate of Completion</div>
    <div class="cert-body">This is to certify that</div>
    <div class="cert-name"><?= htmlspecialchars($cert->user ? $cert->user->name : 'Employee') ?></div>
    <div class="cert-body">has successfully completed the cybersecurity training module</div>
    <div class="cert-module"><?= htmlspecialchars($cert->module ? $cert->module->title : 'Training Module') ?></div>
    <div class="cert-body">and demonstrated competency in cyber threat awareness and best practices.</div>

    <div class="cert-meta">
        <div class="org-name">MTN MoMo Uganda</div>
        <div>IT Security Department</div>
    </div>

    <div class="cert-footer">
        <div class="cert-footer-item">
            <div class="cert-footer-label">Issue Date</div>
            <div class="cert-footer-value"><?= htmlspecialchars($cert->issue_date) ?></div>
        </div>
        <div class="cert-footer-item">
            <div class="cert-footer-label">Certificate ID</div>
            <div class="cert-footer-value cert-code"><?= htmlspecialchars($cert->certificate_code) ?></div>
        </div>
        <div class="cert-footer-item">
            <div class="cert-footer-label">Verify at</div>
            <div class="cert-footer-value" style="font-size:8pt;">ectrts.mtn.co.ug/certificate/verify</div>
        </div>
    </div>
</div>
</body>
</html>
