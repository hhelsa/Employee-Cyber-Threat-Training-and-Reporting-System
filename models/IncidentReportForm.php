<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class IncidentReportForm extends Model
{
    public $category;
    public $description;
    public $occurred_at;
    /**
     * @var UploadedFile[]|null
     * Kept null by default so the file input doesn’t try to render an array “value”.
     */
    public $attachments = null;

    public function rules()
    {
        return [
            [['category', 'description', 'occurred_at'], 'required'],
            ['category', 'in', 'range' => array_keys(self::categories())],
            ['description', 'string', 'min' => 10],
            ['occurred_at', 'datetime', 'format' => 'php:Y-m-d\TH:i'],
            [
                ['attachments'],
                'file',
                'skipOnEmpty' => true,
                'maxFiles' => 5,
                'maxSize' => 5 * 1024 * 1024, // 5MB each
                'extensions' => ['png', 'jpg', 'jpeg', 'pdf', 'txt', 'log', 'csv', 'doc', 'docx', 'xls', 'xlsx'],
                'checkExtensionByMimeType' => true,
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'category' => 'Incident category',
            'description' => 'What happened?',
            'occurred_at' => 'Date reported',
            'attachments' => 'Attachments (optional)',
        ];
    }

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

    /** Kept for existing callers; same list as {@see categories()}. */
    public function categoryOptions(): array
    {
        return self::categories();
    }

    public function saveReport(): ?IncidentReport
    {
        $this->attachments = UploadedFile::getInstances($this, 'attachments');
        if (!$this->validate()) {
            return null;
        }
        $report = new IncidentReport();
        $report->user_id = (int) Yii::$app->user->id;
        $report->reference_number = IncidentReport::generateReferenceNumber();
        $report->category = $this->category;
        $report->description = $this->description;
        $report->occurred_at = date('Y-m-d H:i:s', strtotime($this->occurred_at));
        $report->status = IncidentReport::defaultStatusForNewReport();
        if (!$report->save()) {
            return null;
        }

        if ($this->attachments) {
            $baseDir = Yii::getAlias('@runtime/incident-uploads');
            if (!is_dir($baseDir)) {
                @mkdir($baseDir, 0775, true);
            }
            $reportDir = $baseDir . DIRECTORY_SEPARATOR . $report->reference_number;
            if (!is_dir($reportDir)) {
                @mkdir($reportDir, 0775, true);
            }

            foreach ($this->attachments as $file) {
                if (!$file instanceof UploadedFile || $file->error !== UPLOAD_ERR_OK) {
                    continue;
                }
                $safeExt = strtolower((string) $file->getExtension());
                $storedName = 'att-' . bin2hex(random_bytes(8)) . ($safeExt ? ('.' . $safeExt) : '');
                $absPath = $reportDir . DIRECTORY_SEPARATOR . $storedName;
                if (!$file->saveAs($absPath, false)) {
                    continue;
                }

                $att = new IncidentAttachment();
                $att->report_id = (int) $report->id;
                $att->stored_path = $absPath;
                $att->original_name = (string) ($file->name ?? $storedName);
                $att->mime_type = (string) ($file->type ?? null);
                $att->size_bytes = (int) ($file->size ?? 0);
                $att->uploaded_by = (int) Yii::$app->user->id;
                $att->save(false);
            }
        }

        return $report;
    }
}
