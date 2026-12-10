<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use app\models\IncidentReport;
use app\models\IncidentReportForm;
use app\models\IncidentReportUpdateForm;
use app\models\User;
use app\models\IncidentAttachment;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class IncidentController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
        ];
    }

    /**
     * Lists incidents reported by the signed-in user only.
     */
    public function actionMyReports()
    {
        $reports = IncidentReport::find()
            ->where(['user_id' => (int) Yii::$app->user->id])
            ->with(['latestStatusLog'])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        return $this->render('my-reports', [
            'reports' => $reports,
        ]);
    }

    public function actionView(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;

        $report = IncidentReport::find()
            ->with([
                'attachments',
                'latestStatusLog',
                'latestStatusLog.changer',
                'statusLogs',
                'statusLogs.changer',
            ])
            ->where(['id' => $id])
            ->one();

        if (!$report) {
            throw new NotFoundHttpException('Incident not found.');
        }

        $isOwner = ((int) $report->user_id === (int) Yii::$app->user->id);
        if (!$isOwner && !$u->isItStaff()) {
            throw new ForbiddenHttpException('You do not have permission to view this incident.');
        }

        return $this->render('view', [
            'report' => $report,
            'canEdit' => $isOwner && IncidentReport::normalizeStatus((string) $report->status) === IncidentReport::STATUS_OPEN,
        ]);
    }

    public function actionUpdate(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;

        $report = IncidentReport::find()
            ->with(['attachments', 'latestStatusLog'])
            ->where(['id' => $id])
            ->one();

        if (!$report) {
            throw new NotFoundHttpException('Incident not found.');
        }

        $isOwner = ((int) $report->user_id === (int) Yii::$app->user->id);
        if (!$isOwner && !$u->isItStaff()) {
            throw new ForbiddenHttpException('You do not have permission to edit this incident.');
        }

        if ($isOwner && IncidentReport::normalizeStatus((string) $report->status) !== IncidentReport::STATUS_OPEN) {
            throw new ForbiddenHttpException('This incident can no longer be edited.');
        }

        $model = new IncidentReportUpdateForm();
        $model->loadFromReport($report);

        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->saveToReport($report)) {
            Yii::$app->session->setFlash('success', 'Incident updated.');
            return $this->redirect(['incident/view', 'id' => (int) $report->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'report' => $report,
        ]);
    }

    public function actionAttachmentDownload(int $id)
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;

        $att = IncidentAttachment::find()->with('report')->where(['id' => $id])->one();
        if (!$att || !$att->report) {
            throw new NotFoundHttpException('Attachment not found.');
        }

        $isOwner = ((int) $att->report->user_id === (int) Yii::$app->user->id);
        if (!$isOwner && !$u->isItStaff()) {
            throw new ForbiddenHttpException('You do not have permission to download this attachment.');
        }

        $path = (string) $att->stored_path;
        if ($path === '' || !is_file($path)) {
            throw new NotFoundHttpException('Attachment file missing.');
        }

        return Yii::$app->response->sendFile($path, (string) $att->original_name, [
            'mimeType' => $att->mime_type ?: null,
            'inline' => false,
        ]);
    }

    public function actionReport()
    {
        $model = new IncidentReportForm();
        if ($model->load(Yii::$app->request->post()) && ($report = $model->saveReport())) {
            Yii::$app->mailer->compose()
                ->setTo(Yii::$app->user->identity->email)
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setSubject('ECTRTS incident received — ' . $report->reference_number)
                ->setTextBody("Your report was received.\nReference: {$report->reference_number}\n\nYou will be notified when the status changes.\n")
                ->send();

            Yii::$app->session->setFlash('success', 'Incident logged. Reference: ' . $report->reference_number . '. A confirmation was sent to your email.');
            return $this->redirect(['dashboard/index']);
        }

        return $this->render('report', ['model' => $model]);
    }
}
