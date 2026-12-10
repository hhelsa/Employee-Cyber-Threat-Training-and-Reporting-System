<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\db\Expression;
use yii\web\Controller;
use app\models\IncidentReport;
use app\models\TrainingEnrolment;
use app\models\QuizAttempt;
use app\models\TrainingModule;
use app\models\Department;
use app\models\User;

class DashboardController extends Controller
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

    public function actionIndex()
    {
        /** @var User $u */
        $u = Yii::$app->user->identity;

        // IT admin sees a system-wide overview.
        if ($u->isItAdmin()) {
            $openIncidents = IncidentReport::countNonClosedForKpi();
            $closedIncidents = IncidentReport::countClosedForKpi();

            $totalUsers = User::find()->where(['status' => User::STATUS_ACTIVE])->count();
            $departmentsCount = Department::find()->count();

            $totalTrainingModules = TrainingModule::find()->count();
            $activeTrainingModules = TrainingModule::find()->where(['status' => 'active'])->count();

            // Pending resources are enrolments that are not completed and have not expired.
            $enrolmentsPending = TrainingEnrolment::find()
                ->where(['in', 'status', ['assigned', 'in_progress', 'overdue']])
                ->count();
            $enrolmentsCompleted = TrainingEnrolment::find()->where(['status' => 'completed'])->count();
            // Includes enrolments marked overdue and those with due_at in the past.
            $enrolmentsOverdue = TrainingEnrolment::find()
                ->where(['!=', 'status', 'completed'])
                ->andWhere(['!=', 'status', 'expired'])
                ->andWhere(new Expression('(status = :overdue OR (due_at IS NOT NULL AND due_at < CURRENT_DATE))', [':overdue' => 'overdue']))
                ->count();

            $quizAttemptsTotal = QuizAttempt::find()->count();
            $quizAttemptsPassed = QuizAttempt::find()->where(['passed' => true])->count();
            $passRate = $quizAttemptsTotal > 0 ? round(($quizAttemptsPassed / $quizAttemptsTotal) * 100, 1) : 0.0;

            $recentIncidents = IncidentReport::find()
                ->with(['reporter'])
                ->orderBy(['created_at' => SORT_DESC])
                ->limit(8)
                ->all();

            return $this->render('admin', [
                'user' => $u,
                'openIncidents' => $openIncidents,
                'closedIncidents' => $closedIncidents,
                'totalUsers' => $totalUsers,
                'departmentsCount' => $departmentsCount,

                'totalTrainingModules' => $totalTrainingModules,
                'activeTrainingModules' => $activeTrainingModules,

                'enrolmentsPending' => $enrolmentsPending,
                'enrolmentsCompleted' => $enrolmentsCompleted,
                'enrolmentsOverdue' => $enrolmentsOverdue,

                'quizAttemptsTotal' => $quizAttemptsTotal,
                'quizAttemptsPassed' => $quizAttemptsPassed,
                'passRate' => $passRate,

                'recentIncidents' => $recentIncidents,

                'simStats' => \app\models\SimulationCampaign::stats(),
                'simCampaigns' => \app\models\SimulationCampaign::find()->count(),
                'recentCampaigns' => \app\models\SimulationCampaign::find()
                    ->where(['status' => \app\models\SimulationCampaign::STATUS_COMPLETED])
                    ->orderBy(['sent_at' => SORT_DESC])
                    ->limit(3)
                    ->all(),
            ]);
        }

        // Staff/employee sees their own personal KPIs.
        $enrolments = TrainingEnrolment::find()
            ->where(['user_id' => $u->id])
            ->with('module')
            ->orderBy(['due_at' => SORT_ASC, 'assigned_at' => SORT_DESC])
            ->limit(12)
            ->all();

        $incidentRaisedCount = IncidentReport::find()->where(['user_id' => (int) $u->id])->count();
        $quizAttemptsTotal = QuizAttempt::find()
            ->joinWith(['enrolment'])
            ->where(['training_enrolment.user_id' => (int) $u->id])
            ->count();

        $attemptedResourcesCount = TrainingEnrolment::find()
            ->where(['user_id' => (int) $u->id])
            ->andWhere(['>', 'attempts', 0])
            ->count();

        // Pending resources = all enrolments that are not completed and have not expired.
        $pendingResourcesCount = TrainingEnrolment::find()
            ->where(['user_id' => (int) $u->id])
            ->andWhere(['in', 'status', ['assigned', 'in_progress', 'overdue']])
            ->count();

        $overdueResourcesCount = TrainingEnrolment::find()
            ->where(['user_id' => (int) $u->id])
            ->andWhere(['!=', 'status', 'completed'])
            ->andWhere(['!=', 'status', 'expired'])
            ->andWhere(new Expression('(status = :overdue OR (due_at IS NOT NULL AND due_at < CURRENT_DATE))', [':overdue' => 'overdue']))
            ->count();

        $resourcesAssignedCount = TrainingEnrolment::find()->where(['user_id' => (int) $u->id])->count();

        return $this->render('index', [
            'user' => $u,
            'enrolments' => $enrolments,
            'resourcesAssignedCount' => $resourcesAssignedCount,
            'incidentRaisedCount' => $incidentRaisedCount,
            'quizAttemptsTotal' => $quizAttemptsTotal,
            'attemptedResourcesCount' => $attemptedResourcesCount,
            'pendingResourcesCount' => $pendingResourcesCount,
            'overdueResourcesCount' => $overdueResourcesCount,
        ]);
    }
}
