<?php
namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use app\models\ThreatUpdate;
use app\models\User;
use app\models\Department;
use app\models\TrainingModule;

/**
 * Employee Cyber Threat Training and Reporting System
 * ThreatUpdateController — manages the Cyber Threat Updates module.
 *
 * Employee routes:  /threat-update/index, /threat-update/view
 * Admin routes:     /threat-update/admin, /threat-update/create, /threat-update/update, /threat-update/delete, /threat-update/publish
 */
class ThreatUpdateController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete'  => ['post'],
                    'publish' => ['post'],
                    'archive' => ['post'],
                ],
            ],
        ];
    }

    // ─── EMPLOYEE FACING ──────────────────────────────────────────

    /**
     * Employee: list of published threat updates visible to current user.
     */
    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $updates = ThreatUpdate::visibleForUser($user);

        return $this->render('index', [
            'updates' => $updates,
        ]);
    }

    /**
     * View a single threat update (employees may only see published ones; admins see all).
     */
    public function actionView(int $id)
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $update = ThreatUpdate::find()
            ->where(['id' => $id])
            ->with(['department', 'trainingModule', 'creator'])
            ->one();

        if (!$update) {
            throw new NotFoundHttpException('Threat update not found.');
        }

        // Employees can only view published updates for their department (or all-dept).
        if (!$user->isItStaff()) {
            $isPublished = $update->status === ThreatUpdate::STATUS_PUBLISHED;
            $deptMatch = ($update->department_id === null || $update->department_id == $user->department_id);
            if (!$isPublished || !$deptMatch) {
                throw new ForbiddenHttpException('You do not have access to this threat update.');
            }
        }

        return $this->render('view', [
            'update' => $update,
        ]);
    }

    // ─── ADMIN FACING ─────────────────────────────────────────────

    /**
     * Admin: list all threat updates (all statuses).
     */
    public function actionAdmin()
    {
        $this->requireAdmin();

        $updates = ThreatUpdate::find()
            ->with(['department', 'creator'])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        return $this->render('admin', [
            'updates' => $updates,
        ]);
    }

    /**
     * Admin: create a new threat update.
     */
    public function actionCreate()
    {
        $this->requireAdmin();

        $model = new ThreatUpdate();
        $model->status = ThreatUpdate::STATUS_DRAFT;
        $model->created_by = (int) Yii::$app->user->id;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Threat update created as draft.');
            return $this->redirect(['admin']);
        }

        return $this->render('edit', [
            'model'       => $model,
            'departments' => Department::find()->orderBy('name')->all(),
            'modules'     => TrainingModule::find()->where(['status' => 'active'])->orderBy('title')->all(),
        ]);
    }

    /**
     * Admin: edit an existing threat update.
     */
    public function actionUpdate(int $id)
    {
        $this->requireAdmin();
        $model = $this->findModel($id);

        if ($model->status === ThreatUpdate::STATUS_PUBLISHED) {
            Yii::$app->session->setFlash('warning', 'This update is already published. Archive it first to make edits.');
            return $this->redirect(['view', 'id' => $id]);
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Threat update saved.');
            return $this->redirect(['admin']);
        }

        return $this->render('edit', [
            'model'       => $model,
            'departments' => Department::find()->orderBy('name')->all(),
            'modules'     => TrainingModule::find()->where(['status' => 'active'])->orderBy('title')->all(),
        ]);
    }

    /**
     * Admin: publish a draft threat update and send email notifications.
     */
    public function actionPublish(int $id)
    {
        $this->requireAdmin();
        $model = $this->findModel($id);

        if ($model->status !== ThreatUpdate::STATUS_DRAFT) {
            Yii::$app->session->setFlash('danger', 'Only draft updates can be published.');
            return $this->redirect(['admin']);
        }

        $model->status = ThreatUpdate::STATUS_PUBLISHED;
        if ($model->save(false)) {
            $sent = $model->notifyAffectedEmployees();
            Yii::$app->session->setFlash('success', "Threat update published. Notifications sent to {$sent} employees.");
        } else {
            Yii::$app->session->setFlash('danger', 'Failed to publish threat update.');
        }

        return $this->redirect(['admin']);
    }

    /**
     * Admin: archive a published threat update.
     */
    public function actionArchive(int $id)
    {
        $this->requireAdmin();
        $model = $this->findModel($id);
        $model->status = ThreatUpdate::STATUS_ARCHIVED;
        $model->save(false);
        Yii::$app->session->setFlash('success', 'Threat update archived.');
        return $this->redirect(['admin']);
    }

    /**
     * Admin: delete a threat update (draft or archived only).
     */
    public function actionDelete(int $id)
    {
        $this->requireAdmin();
        $model = $this->findModel($id);

        if ($model->status === ThreatUpdate::STATUS_PUBLISHED) {
            Yii::$app->session->setFlash('danger', 'Archive the update before deleting it.');
            return $this->redirect(['admin']);
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'Threat update deleted.');
        return $this->redirect(['admin']);
    }

    // ─── HELPERS ──────────────────────────────────────────────────

    private function requireAdmin(): void
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage threat updates.');
        }
    }

    private function findModel(int $id): ThreatUpdate
    {
        $model = ThreatUpdate::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Threat update not found.');
        }
        return $model;
    }
}
