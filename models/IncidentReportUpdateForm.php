<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class IncidentReportUpdateForm extends Model
{
    public $category;
    public $description;
    public $occurred_at;
    /**
     * @var UploadedFile[]|null
     */
    public $attachments = null;

    public function rules()
    {
        return [
            [['category', 'description', 'occurred_at'], 'required'],
            ['description', 'string', 'min' => 10],
            ['occurred_at', 'safe'],
            [
                ['attachments'],
                'file',
                'skipOnEmpty' => true,
                'maxFiles' => 5,
                'maxSize' => 5 * 1024 * 1024,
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
            'attachments' => 'Add attachments (optional)',
        ];
    }

    public function loadFromReport(IncidentReport $report): void
    {
        $this->category = (string) $report->category;
        $this->description = (string) $report->description;
        $this->occurred_at = (string) $report->occurred_at;
    }

    public function saveToReport(IncidentReport $report): bool
    {
        $this->attachments = UploadedFile::getInstances($this, 'attachments');
        if (!$this->validate()) {
            return false;
        }

        $report->category = (string) $this->category;
        $report->description = (string) $this->description;
        $report->occurred_at = (string) $this->occurred_at;
        if (!$report->save(false, ['category', 'description', 'occurred_at'])) {
            return false;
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

        return true;
    }
}

