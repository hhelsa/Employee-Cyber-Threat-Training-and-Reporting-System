<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use app\models\Department;
use app\models\SimulationCampaign;
use app\models\SimulationResult;
use app\models\User;

/**
 * Employee Cyber Threat Training and Reporting System
 * EmailSimulationController — phishing simulation campaigns.
 *
 * IT admin:  index, create, update, send, cancel, results
 * Employee:  my (own simulation history), report-mine
 * Public:    track (tracking link in the email), report (report link in the email)
 */
class EmailSimulationController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // Links inside the simulated email work whether or not the recipient is signed in.
                    ['allow' => true, 'actions' => ['track', 'report'], 'roles' => ['?', '@']],
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'send' => ['post'],
                    'cancel' => ['post'],
                    'report-mine' => ['post'],
                ],
            ],
        ];
    }

    // ─── IT ADMIN ─────────────────────────────────────────────────

    public function actionIndex()
    {
        $this->requireAdmin();

        $campaigns = SimulationCampaign::find()
            ->with(['departments', 'creator'])
            ->orderBy(['send_at' => SORT_DESC, 'id' => SORT_DESC])
            ->all();

        $stats = [];
        foreach ($campaigns as $c) {
            $stats[$c->id] = SimulationCampaign::stats((int) $c->id);
        }

        return $this->render('index', [
            'campaigns' => $campaigns,
            'stats' => $stats,
            'overall' => SimulationCampaign::stats(),
        ]);
    }

    public function actionCreate()
    {
        $this->requireAdmin();

        $model = new SimulationCampaign(['scenario' => 'form']);
        $model->send_at = date('Y-m-d\TH:i');
        $model->template = array_key_first(SimulationCampaign::templates());

        if ($model->load(Yii::$app->request->post())) {
            $model->created_by = (int) Yii::$app->user->id;
            $model->status = SimulationCampaign::STATUS_SCHEDULED;
            if ($model->saveWithDepartments()) {
                Yii::$app->session->setFlash('success', 'Campaign scheduled. Use "Send now" to deliver it immediately, or it will go out at the send time.');
                return $this->redirect(['results', 'id' => $model->id]);
            }
        }

        return $this->render('edit', [
            'model' => $model,
            'departments' => Department::find()->orderBy('name')->all(),
        ]);
    }

    public function actionUpdate(int $id)
    {
        $this->requireAdmin();
        $model = $this->findCampaign($id);
        if ($model->status !== SimulationCampaign::STATUS_SCHEDULED) {
            Yii::$app->session->setFlash('warning', 'Only scheduled campaigns can be edited.');
            return $this->redirect(['results', 'id' => $id]);
        }
        $model->scenario = 'form';
        $model->send_at = date('Y-m-d\TH:i', strtotime((string) $model->send_at));

        if ($model->load(Yii::$app->request->post()) && $model->saveWithDepartments()) {
            Yii::$app->session->setFlash('success', 'Campaign updated.');
            return $this->redirect(['results', 'id' => $model->id]);
        }

        return $this->render('edit', [
            'model' => $model,
            'departments' => Department::find()->orderBy('name')->all(),
        ]);
    }

    public function actionSend(int $id)
    {
        $this->requireAdmin();
        $model = $this->findCampaign($id);
        if ($model->status !== SimulationCampaign::STATUS_SCHEDULED) {
            Yii::$app->session->setFlash('warning', 'This campaign has already been sent or was cancelled.');
            return $this->redirect(['results', 'id' => $id]);
        }

        $sent = $model->send();
        Yii::$app->session->setFlash('success', "Simulation sent to {$sent} recipient(s).");
        return $this->redirect(['results', 'id' => $id]);
    }

    public function actionCancel(int $id)
    {
        $this->requireAdmin();
        $model = $this->findCampaign($id);
        if ($model->status === SimulationCampaign::STATUS_SCHEDULED) {
            $model->status = SimulationCampaign::STATUS_CANCELLED;
            $model->save(false, ['status']);
            Yii::$app->session->setFlash('success', 'Campaign cancelled.');
        }
        return $this->redirect(['index']);
    }

    public function actionResults(int $id)
    {
        $this->requireAdmin();
        $model = $this->findCampaign($id);

        $results = SimulationResult::find()
            ->where(['campaign_id' => $model->id])
            ->with(['user.department'])
            ->orderBy(['clicked' => SORT_DESC, 'self_reported' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        return $this->render('results', [
            'model' => $model,
            'stats' => SimulationCampaign::stats((int) $model->id),
            'departmentStats' => $model->departmentStats(),
            'results' => $results,
            'recipientCount' => count($model->findRecipients()),
        ]);
    }

    // ─── EMPLOYEE ─────────────────────────────────────────────────

    /** Employee: their own phishing-test history, with a button to report an email. */
    public function actionMy()
    {
        $results = SimulationResult::find()
            ->where(['user_id' => (int) Yii::$app->user->id])
            ->andWhere(['not', ['sent_at' => null]])
            ->with('campaign')
            ->orderBy(['sent_at' => SORT_DESC])
            ->all();

        return $this->render('my', ['results' => $results]);
    }

    /** Employee: report a received simulation email from inside the app. */
    public function actionReportMine(int $id)
    {
        $result = SimulationResult::findOne(['id' => $id, 'user_id' => (int) Yii::$app->user->id]);
        if (!$result) {
            throw new NotFoundHttpException('Email not found.');
        }
        $result->recordReport();
        Yii::$app->session->setFlash('success', 'Thanks for reporting! That email was a phishing simulation — reporting it was exactly the right call.');
        return $this->redirect(['my']);
    }

    // ─── PUBLIC (links in the simulated email) ─────────────────────

    /** Tracking link: records the click and shows the red-flag analysis page. */
    public function actionTrack(string $t = '')
    {
        $result = SimulationResult::findByToken($t);
        if (!$result) {
            throw new NotFoundHttpException('This link is not valid.');
        }
        $result->recordClick();

        return $this->render('track', [
            'campaignName' => $result->campaign->name ?? null,
            'reportUrl' => ['/email-simulation/report', 't' => $result->token],
        ]);
    }

    /** "Report phishing" link in the email footer. */
    public function actionReport(string $t = '')
    {
        $result = SimulationResult::findByToken($t);
        if (!$result) {
            throw new NotFoundHttpException('This link is not valid.');
        }
        $result->recordReport();

        return $this->render('reported', [
            'campaignName' => $result->campaign->name ?? null,
            'clicked' => (bool) $result->clicked,
        ]);
    }

    // ─── HELPERS ──────────────────────────────────────────────────

    private function requireAdmin(): void
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;
        if (!$u->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can manage phishing simulations.');
        }
    }

    private function findCampaign(int $id): SimulationCampaign
    {
        $model = SimulationCampaign::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Campaign not found.');
        }
        return $model;
    }
}
