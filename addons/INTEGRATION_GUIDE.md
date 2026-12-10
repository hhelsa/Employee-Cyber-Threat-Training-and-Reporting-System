# ECTRTS — New Files Integration Guide

## What This Package Contains

This package contains all **new files** required to implement the changes described in:
- SYSTEM CHANGE REQUIREMENTS.docx
- Training Module UI/UX Enhancement Requirements.docx

---

## File Map — Where Each File Goes

| File in this package | Copy to in your project |
|---|---|
| `models/ThreatUpdate.php` | `models/ThreatUpdate.php` |
| `models/Certificate.php` | `models/Certificate.php` |
| `controllers/ThreatUpdateController.php` | `controllers/ThreatUpdateController.php` |
| `controllers/CertificateController.php` | `controllers/CertificateController.php` |
| `migrations/m260624_000001_*.php` | `migrations/m260624_000001_ectrts_014_threat_update.php` |
| `migrations/m260624_000002_*.php` | `migrations/m260624_000002_ectrts_015_certificate.php` |
| `migrations/m260624_000003_*.php` | `migrations/m260624_000003_ectrts_016_incident_status_enum.php` |
| `views/training/index_new.php` | **REPLACE** `views/training/index.php` |
| `views/certificate/index.php` | `views/certificate/index.php` (new folder) |
| `views/certificate/view.php` | `views/certificate/view.php` |
| `views/certificate/verify.php` | `views/certificate/verify.php` |
| `views/certificate/_pdf_template.php` | `views/certificate/_pdf_template.php` |
| `views/threat-update/index.php` | `views/threat-update/index.php` (new folder) |
| `views/threat-update/view.php` | `views/threat-update/view.php` |
| `views/threat-update/admin.php` | `views/threat-update/admin.php` |
| `views/threat-update/edit.php` | `views/threat-update/edit.php` |
| `views/email-simulation/track_new.php` | **REPLACE** `views/email-simulation/track.php` |
| `ectvs_additions.css` | **APPEND** contents to `web/css/ectvs.css` |

---

## Files You Must EDIT (not replace)

### 1. `config/web.php` — Rebranding
Change lines:
```php
// BEFORE:
'id' => 'ectvs',
'name' => 'ECTVS',

// AFTER:
'id' => 'ectrts',
'name' => 'Employee Cyber Threat Training and Reporting System',
```

### 2. `views/layouts/_sidebar_nav.php` — Navigation + Rebranding
Change the subtitle text:
```php
// BEFORE:
<div class="small text-white-50 mt-1">Cyber threat vigilance</div>

// AFTER:
<div class="small text-white-50 mt-1">Cyber Threat Training & Reporting</div>
```

Add to the employee items block (after 'Training Resources'):
```php
$items[] = ['key' => 'threat-updates', 'label' => 'Cyber Threat Updates',
    'url' => ['/threat-update/index'], 'icon' => 'bi-shield-fill-exclamation'];
$items[] = ['key' => 'my-certs', 'label' => 'My Certificates',
    'url' => ['/certificate/index'], 'icon' => 'bi-patch-check'];
```

Add to the admin items block:
```php
$items[] = ['key' => 'admin-threats', 'label' => 'Threat Updates',
    'url' => ['/threat-update/admin'], 'icon' => 'bi-shield-fill-exclamation'];
$items[] = ['key' => 'admin-certs', 'label' => 'Certificates',
    'url' => ['/certificate/index'], 'icon' => 'bi-patch-check-fill'];
```

Also add 'threat-updates', 'my-certs', 'admin-threats', 'admin-certs' cases to the `$navActive` switch block.

### 3. `controllers/TrainingController.php` — Auto-Certificate on Quiz Pass
In `actionTake()`, find the `if ($pass)` block and replace:
```php
// BEFORE:
if ($pass) {
    $enrolment->status = 'completed';
    $enrolment->completed_at = new Expression('CURRENT_TIMESTAMP');
    Yii::$app->session->setFlash('success', 'Quiz passed.');
    $enrolment->save(false);
    return $this->redirect(['training/index']);
}

// AFTER:
if ($pass) {
    $enrolment->status = 'completed';
    $enrolment->completed_at = new Expression('CURRENT_TIMESTAMP');
    $enrolment->save(false);
    // Auto-generate certificate
    \app\models\Certificate::generate($userId, $module->id);
    Yii::$app->session->setFlash('success', 'Quiz passed! Your certificate has been issued — view it in My Certificates.');
    return $this->redirect(['/certificate/index']);
}
```

### 4. `models/IncidentReportForm.php` — Category Dropdown
Add this static method to the class:
```php
public static function categories(): array
{
    return [
        'phishing'           => 'Phishing',
        'smishing'           => 'Smishing',
        'whaling'            => 'Whaling',
        'insider_threat'     => 'Insider Threat',
        'malware'            => 'Malware',
        'credential_theft'   => 'Credential Theft',
        'suspicious_link'    => 'Suspicious Link',
        'data_leakage'       => 'Data Leakage',
        'unauthorized_access'=> 'Unauthorized Access',
        'other'              => 'Other',
    ];
}
```
And update the category validation rule in `rules()`:
```php
// BEFORE:
['category', 'string', 'max' => 128],

// AFTER:
['category', 'in', 'range' => array_keys(self::categories())],
```

Then in `views/incident/report.php`, change the category text input to a dropdown:
```php
// BEFORE:
<?= $form->field($model, 'category')->textInput() ?>

// AFTER:
<?= $form->field($model, 'category')->dropDownList(
    \app\models\IncidentReportForm::categories(),
    ['class' => 'form-select', 'prompt' => '— Select threat type —']
) ?>
```

### 5. `controllers/EmailSimulationController.php` — Track Action Update
Find the `actionTrack()` method (or wherever the simulation click is recorded) and ensure it renders the new view instead of redirecting:
```php
// After recording the click in simulation_result:
return $this->render('track', [
    'campaignName' => $campaign->name ?? null,
]);
```

---

## Composer Dependency (Required for PDF)
```bash
composer require mpdf/mpdf
```
Run this before deployment. Without it, certificate PDF downloads will show an error (but all other features will work).

---

## Run Migrations (in order)
```bash
php yii migrate --interactive=0
```
This runs all three new migrations automatically in timestamp order.

---

## Post-Deployment Checks
1. Log in as employee → verify "Cyber Threat Updates" and "My Certificates" appear in sidebar
2. Log in as IT Admin → verify "Threat Updates" and "Certificates" appear in admin sidebar
3. Create a threat update (draft) → publish it → check that email notification is sent (runtime/mail/)
4. Complete a training quiz as employee → verify certificate is issued automatically
5. Go to My Certificates → verify visual certificate cards appear → test Download PDF
6. Click a phishing simulation link → verify red-flag analysis page appears
7. Submit an incident report → verify the category dropdown shows 10 types
