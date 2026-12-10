<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use app\models\User;
use app\models\IncidentReport;
use app\models\IncidentStatusLog;
use app\models\TrainingEnrolment;
use app\models\TrainingModule;
use app\models\QuizQuestion;
use app\models\TrainingContentAsset;
use yii\db\Expression;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class AdminController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            /** @var User $u */
                            $u = Yii::$app->user->identity;
                            return $u->isItStaff();
                        },
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'openIncidents' => IncidentReport::countNonClosedForKpi(),
            'totalUsers' => User::find()->where(['status' => User::STATUS_ACTIVE])->count(),
            'trainingRows' => TrainingEnrolment::find()->where(['status' => 'completed'])->count(),
        ]);
    }

    public function actionIncidents()
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage incidents.');
        }
        $reports = IncidentReport::find()
            ->with([
                'reporter',
                'latestStatusLog',
                'attachments',
            ])
            ->orderBy(['created_at' => SORT_DESC])
            ->limit(100)
            ->all();
        return $this->render('incidents', ['reports' => $reports]);
    }

    public function actionIncidentStatus(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItAdmin()) {
            throw new ForbiddenHttpException('Only IT administrators can update incident status.');
        }

        $report = IncidentReport::find()->with('reporter')->where(['id' => $id])->one();
        if (!$report) {
            throw new NotFoundHttpException('Incident report not found.');
        }

        $newStatus = (string) Yii::$app->request->post('status', '');
        $reason = trim((string) Yii::$app->request->post('reason', ''));

        $newStatus = IncidentReport::normalizeStatus($newStatus);
        if (!in_array($newStatus, IncidentReport::allowedStatusesForSuperAdmin(), true)) {
            Yii::$app->session->setFlash('danger', 'Invalid status selected.');
            return $this->redirect(['admin/incidents']);
        }
        if ($reason === '') {
            Yii::$app->session->setFlash('danger', 'Reason is required when updating incident status.');
            return $this->redirect(['admin/incidents']);
        }

        $oldStatus = IncidentReport::normalizeStatus((string) $report->status);
        if ($oldStatus === $newStatus) {
            Yii::$app->session->setFlash('warning', 'No change: incident is already in this status.');
            return $this->redirect(['admin/incidents']);
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            $report->status = $newStatus;
            if (!$report->save(false, ['status'])) {
                throw new \RuntimeException('Failed to update incident.');
            }

            $log = new IncidentStatusLog();
            $log->report_id = (int) $report->id;
            $log->from_status = $oldStatus;
            $log->to_status = $newStatus;
            $log->changed_by = (int) Yii::$app->user->id;
            $log->notes = $reason;
            if (!$log->save(false)) {
                throw new \RuntimeException('Failed to write status log.');
            }

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::$app->session->setFlash('danger', 'Failed to update status. Please try again.');
            return $this->redirect(['admin/incidents']);
        }

        // Notify reporter (best-effort, don’t block UI if mail fails).
        try {
            if ($report->reporter && $report->reporter->email) {
                Yii::$app->mailer->compose()
                    ->setTo($report->reporter->email)
                    ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                    ->setSubject('Incident status updated — ' . $report->reference_number)
                    ->setTextBody(
                        "Your incident status was updated.\n" .
                        "Reference: {$report->reference_number}\n" .
                        "Status: {$newStatus}\n" .
                        "Reason: {$reason}\n"
                    )
                    ->send();
            }
        } catch (\Throwable $e) {
            // ignore
        }

        Yii::$app->session->setFlash('success', 'Incident status updated.');
        return $this->redirect(['admin/incidents']);
    }

    public function actionConfiguration()
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItAdmin()) {
            throw new ForbiddenHttpException('Only IT administrators can change system configuration.');
        }
        return $this->render('configuration');
    }

    public function actionDepartments()
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage departments.');
        }

        $model = new \app\models\Department();

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('Department', []);
            $model->name = trim((string) ($post['name'] ?? ''));
            $code = trim((string) ($post['code'] ?? ''));
            $model->code = $code !== '' ? $code : null;

            if ($model->name === '') {
                Yii::$app->session->setFlash('danger', 'Department name is required.');
                return $this->redirect(['admin/departments']);
            }

            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Department saved.');
                return $this->redirect(['admin/departments']);
            }
            Yii::$app->session->setFlash('danger', 'Failed to save department.');
        }

        $departments = \app\models\Department::find()->orderBy(['name' => SORT_ASC, 'id' => SORT_ASC])->all();
        return $this->render('departments', [
            'model' => $model,
            'departments' => $departments,
        ]);
    }

    public function actionTraining()
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage training modules.');
        }

        $modules = TrainingModule::find()
            ->orderBy(['updated_at' => SORT_DESC, 'created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(200)
            ->all();

        return $this->render('training', ['modules' => $modules]);
    }

    public function actionTrainingEdit(int $id = 0)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage training modules.');
        }

        $model = $id ? TrainingModule::findOne(['id' => $id]) : new TrainingModule();
        if (!$model) {
            throw new NotFoundHttpException('Training module not found.');
        }

        if ($model->isNewRecord) {
            $model->status = 'draft';
            $model->pass_score_percent = 70;
            $model->content_type = 'mixed';
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('TrainingModule', []);
            $model->title = trim((string) ($post['title'] ?? $model->title));
            $model->description = (string) ($post['description'] ?? $model->description);
            $model->pass_score_percent = (float) ($post['pass_score_percent'] ?? $model->pass_score_percent);
            $model->video_url = trim((string) ($post['video_url'] ?? $model->video_url));
            $model->expires_at = ($post['expires_at'] ?? $model->expires_at) ?: null;

            if ($model->isNewRecord) {
                $model->created_by = (int) Yii::$app->user->id;
                $model->created_at = new Expression('CURRENT_TIMESTAMP');
            }
            if ($model->save(false)) {
                // Department targeting: if any departments are selected, only those departments see the module.
                // If none selected, module is treated as global (all departments).
                $deptIdsRaw = Yii::$app->request->post('departments', []);
                $deptIdsRaw = is_array($deptIdsRaw) ? $deptIdsRaw : [];
                $deptIds = [];
                $allSelected = false;
                foreach ($deptIdsRaw as $v) {
                    $v = (string) $v;
                    if ($v === '__all__') {
                        $allSelected = true;
                        break;
                    }
                    if (ctype_digit($v) && (int) $v > 0) {
                        $deptIds[] = (int) $v;
                    }
                }
                $deptIds = array_values(array_unique($deptIds));

                if ($model->id) {
                    Yii::$app->db->createCommand()->delete('training_module_department', ['module_id' => (int) $model->id])->execute();
                    if (!$allSelected && $deptIds) {
                        foreach ($deptIds as $deptId) {
                            Yii::$app->db->createCommand()->insert('training_module_department', [
                                'module_id' => (int) $model->id,
                                'department_id' => (int) $deptId,
                            ])->execute();
                        }
                    }
                    $this->processTrainingModuleUploads($model);
                }

                Yii::$app->session->setFlash('success', 'Training module saved.');
                return $this->redirect(['admin/training-edit', 'id' => (int) $model->id]);
            }
            Yii::$app->session->setFlash('danger', 'Failed to save training module.');
        }

        $questions = $model->id
            ? QuizQuestion::find()->where(['module_id' => (int) $model->id])->orderBy(['display_order' => SORT_ASC, 'id' => SORT_ASC])->all()
            : [];

        return $this->render('training-edit', [
            'model' => $model,
            'questions' => $questions,
            'departments' => \app\models\Department::find()->orderBy(['name' => SORT_ASC])->all(),
            'selectedDepartmentIds' => $model->id
                ? array_map('intval', Yii::$app->db->createCommand('SELECT department_id FROM training_module_department WHERE module_id = :mid', [':mid' => (int) $model->id])->queryColumn())
                : [],
        ]);
    }

    public function actionTrainingPublish(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can publish training modules.');
        }

        $model = TrainingModule::findOne(['id' => $id]);
        if (!$model) {
            throw new NotFoundHttpException('Training module not found.');
        }

        $model->status = 'active';
        $model->save(false, ['status']);
        Yii::$app->session->setFlash('success', 'Training module published.');
        return $this->redirect(['admin/training-edit', 'id' => (int) $model->id]);
    }

    public function actionTrainingUnpublish(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can unpublish training modules.');
        }

        $model = TrainingModule::findOne(['id' => $id]);
        if (!$model) {
            throw new NotFoundHttpException('Training module not found.');
        }

        $model->status = 'draft';
        $model->save(false, ['status']);
        Yii::$app->session->setFlash('success', 'Training module unpublished.');
        return $this->redirect(['admin/training-edit', 'id' => (int) $model->id]);
    }

    public function actionTrainingDeactivate(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can deactivate training modules.');
        }

        $model = TrainingModule::findOne(['id' => $id]);
        if (!$model) {
            throw new NotFoundHttpException('Training module not found.');
        }

        $model->status = 'inactive';
        $model->save(false, ['status']);
        Yii::$app->session->setFlash('success', 'Training module deactivated.');
        return $this->redirect(['admin/training-edit', 'id' => (int) $model->id]);
    }

    public function actionTrainingQuizAdd(int $moduleId)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage quizzes.');
        }

        $module = TrainingModule::findOne(['id' => $moduleId]);
        if (!$module) {
            throw new NotFoundHttpException('Training module not found.');
        }

        $q = new QuizQuestion();
        $q->module_id = (int) $module->id;
        $q->display_order = (int) (Yii::$app->request->post('display_order', 0));

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('QuizQuestion', []);
            $q->question_text = trim((string) ($post['question_text'] ?? ''));
            $q->answer = (string) ($post['answer'] ?? '');
            $q->explanation = trim((string) ($post['explanation'] ?? ''));
            $optsRaw = (string) ($post['options_text'] ?? '');
            $opts = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $optsRaw) ?: []), static fn ($s) => $s !== ''));
            $q->options = $opts;
            $q->display_order = (int) ($post['display_order'] ?? 0);
            if ($q->explanation === '') {
                Yii::$app->session->setFlash('danger', 'Explanation is required for every quiz question.');
            } elseif ($q->save()) {
                Yii::$app->session->setFlash('success', 'Quiz question added.');
            } else {
                Yii::$app->session->setFlash('danger', 'Failed to add quiz question. Check all fields.');
            }
        }

        return $this->redirect(['admin/training-edit', 'id' => (int) $module->id]);
    }

    public function actionTrainingResourceDelete(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage training modules.');
        }

        $asset = TrainingContentAsset::findOne(['id' => $id]);
        if (!$asset || $asset->content_type !== TrainingContentAsset::TYPE_FILE) {
            throw new NotFoundHttpException('Resource not found.');
        }

        $moduleId = (int) $asset->module_id;
        $path = (string) $asset->file_path_or_url;
        if ($asset->delete() !== false && $path !== '' && is_file($path)) {
            @unlink($path);
        }

        Yii::$app->session->setFlash('success', 'Resource removed.');
        return $this->redirect(['admin/training-edit', 'id' => $moduleId]);
    }

    private function processTrainingModuleUploads(TrainingModule $model): void
    {
        $files = UploadedFile::getInstancesByName('training_resources');
        if (!$files) {
            return;
        }

        $dir = Yii::getAlias('@runtime/training-uploads/' . (int) $model->id);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $maxOrder = (int) TrainingContentAsset::find()->where(['module_id' => (int) $model->id])->max('display_order');

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile || $file->error !== UPLOAD_ERR_OK) {
                continue;
            }
            $ext = strtolower((string) $file->extension);
            $allowed = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp'];
            if (!in_array($ext, $allowed, true)) {
                Yii::$app->session->addFlash('warning', 'Skipped unsupported file type: ' . $file->name);
                continue;
            }
            $stored = 'res-' . bin2hex(random_bytes(8)) . ($ext !== '' ? '.' . $ext : '');
            $abs = $dir . DIRECTORY_SEPARATOR . $stored;
            if (!$file->saveAs($abs, false)) {
                Yii::$app->session->addFlash('warning', 'Could not save upload: ' . $file->name);
                continue;
            }
            ++$maxOrder;
            $a = new TrainingContentAsset();
            $a->module_id = (int) $model->id;
            $a->content_type = TrainingContentAsset::TYPE_FILE;
            $a->file_path_or_url = $abs;
            $a->original_name = (string) ($file->name ?: $stored);
            $a->mime_type = (string) ($file->type ?: '');
            $a->mime_type = $a->mime_type !== '' ? $a->mime_type : null;
            $a->size_bytes = (int) $file->size;
            $a->display_order = $maxOrder;
            $a->is_primary = false;
            $a->uploaded_by = (int) Yii::$app->user->id;
            if (!$a->save(false)) {
                @unlink($abs);
                Yii::$app->session->addFlash('warning', 'Could not record upload in database: ' . $file->name);
            }
        }
    }
}
