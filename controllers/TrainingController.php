<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use app\models\TrainingEnrolment;
use app\models\TrainingModule;
use app\models\TrainingContentAsset;
use app\models\QuizAttempt;
use app\models\QuizQuestion;
use app\models\User;
use yii\db\Expression;
use yii\helpers\FileHelper;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

class TrainingController extends Controller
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
        $enrolments = TrainingEnrolment::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->with(['module.fileResources'])
            ->orderBy(['due_at' => SORT_ASC, 'module_id' => SORT_ASC])
            ->all();

        return $this->render('index', ['enrolments' => $enrolments]);
    }

    public function actionCatalog()
    {
        $u = Yii::$app->user->identity;
        $deptId = $u ? (int) ($u->department_id ?? 0) : 0;

        $modulesQuery = TrainingModule::find()
            ->where(['status' => 'active'])
            ->with('fileResources')
            ->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC]);

        $modulesQuery->andWhere(new Expression('(training_module.expires_at IS NULL OR training_module.expires_at >= CURRENT_DATE)'));

        $modulesQuery->andWhere(new Expression("
            (
                NOT EXISTS (SELECT 1 FROM training_module_department tmd WHERE tmd.module_id = training_module.id)
                OR EXISTS (SELECT 1 FROM training_module_department tmd2 WHERE tmd2.module_id = training_module.id AND tmd2.department_id = :deptId)
            )
        ", [':deptId' => $deptId]));

        $modules = $modulesQuery->all();

        $enrolments = TrainingEnrolment::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->indexBy('module_id')
            ->all();

        return $this->render('catalog', [
            'modules' => $modules,
            'enrolmentsByModuleId' => $enrolments,
        ]);
    }

    /**
     * Serve an uploaded training file (inline for images/PDF preview, or download).
     *
     * @param string $mode `inline` or `download`
     */
    public function actionModuleResource(int $id, string $mode = 'download')
    {
        $user = Yii::$app->user->identity;
        if (!$user instanceof User) {
            throw new ForbiddenHttpException('Sign in required.');
        }

        $asset = TrainingContentAsset::findOne(['id' => $id, 'content_type' => TrainingContentAsset::TYPE_FILE]);
        if (!$asset || !$this->userCanAccessModuleResources((int) $asset->module_id, $user)) {
            throw new NotFoundHttpException('File not found.');
        }

        $path = (string) $asset->file_path_or_url;
        if ($path === '' || !is_file($path)) {
            throw new NotFoundHttpException('File not found.');
        }

        $downloadName = $asset->original_name ?: basename($path);
        $mime = $asset->mime_type ?: FileHelper::getMimeType($path);
        $inline = ($mode === 'inline');

        return Yii::$app->response->sendFile($path, $downloadName, [
            'mimeType' => $mime,
            'inline' => $inline,
        ]);
    }

    public function actionTake(int $id)
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $module = TrainingModule::findActiveCatalogModuleForUser($id, $user);
        if (!$module) {
            throw new NotFoundHttpException('Training module not found.');
        }

        if (Yii::$app->request->get('dismiss') === '1') {
            Yii::$app->session->remove('quizFeedback_' . $module->id);
            return $this->redirect(['training/take', 'id' => $module->id]);
        }

        $questions = QuizQuestion::find()
            ->where(['module_id' => $module->id])
            ->orderBy(['display_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        if (!$questions) {
            throw new BadRequestHttpException('This module has no quiz questions yet.');
        }

        $fileResources = $module->getFileResources()->all();
        $hasFileResources = $fileResources !== [];

        $userId = (int) Yii::$app->user->id;
        $enrolment = TrainingEnrolment::findOne(['user_id' => $userId, 'module_id' => $module->id]);
        if (!$enrolment) {
            $enrolment = new TrainingEnrolment();
            $enrolment->user_id = $userId;
            $enrolment->module_id = $module->id;
            $enrolment->status = 'assigned';
            if (!$enrolment->save(false)) {
                throw new \RuntimeException('Failed to create enrolment.');
            }
        }

        if (Yii::$app->request->isPost) {
            $posted = Yii::$app->request->post('answers', []);
            if (!is_array($posted)) {
                throw new BadRequestHttpException('Invalid answers payload.');
            }

            if ($hasFileResources) {
                $ack = Yii::$app->request->post('confirm_materials');
                if ($ack !== '1' && $ack !== 1) {
                    Yii::$app->session->setFlash(
                        'danger',
                        'Please confirm you have reviewed the training materials before submitting the quiz.'
                    );
                    return $this->redirect(['training/take', 'id' => $module->id]);
                }
            }

            $correct = 0;
            $total = count($questions);
            $answers = [];
            foreach ($questions as $q) {
                $key = (string) $q->id;
                $given = $posted[$key] ?? null;
                $answers[$key] = $given;
                if ($given !== null && (string) $given === (string) $q->answer) {
                    $correct++;
                }
            }

            $score = $total > 0 ? round(($correct / $total) * 100, 2) : 0.0;
            $pass = (float) $score >= (float) $module->pass_score_percent;

            $attempt = new QuizAttempt();
            $attempt->enrolment_id = (int) $enrolment->id;
            $attempt->answers = $answers;
            $attempt->score_percent = $score;
            $attempt->passed = $pass;
            if (!$attempt->save(false)) {
                throw new \RuntimeException('Failed to save quiz attempt.');
            }

            $enrolment->attempts = (int) $enrolment->attempts + 1;
            $enrolment->last_attempt_at = new Expression('CURRENT_TIMESTAMP');
            $enrolment->score = $score;

            if ($enrolment->started_at === null) {
                $enrolment->started_at = new Expression('CURRENT_TIMESTAMP');
            }

            if ($pass) {
                $enrolment->status = 'completed';
                $enrolment->completed_at = new Expression('CURRENT_TIMESTAMP');
                Yii::$app->session->remove('quizFeedback_' . $module->id);
                $enrolment->save(false);
                // Auto-generate certificate
                \app\models\Certificate::generate($userId, $module->id);
                Yii::$app->session->setFlash('success', 'Quiz passed! Your certificate has been issued — view it in My Certificates.');
                return $this->redirect(['/certificate/index']);
            }

            $enrolment->status = 'in_progress';
            $enrolment->save(false);

            $feedbackItems = [];
            foreach ($questions as $q) {
                $key = (string) $q->id;
                $given = $posted[$key] ?? null;
                if ($given === null || (string) $given !== (string) $q->answer) {
                    $feedbackItems[] = [
                        'question_text' => $q->question_text,
                        'your_answer' => ($given === null || $given === '') ? '(no answer)' : (string) $given,
                        'correct_answer' => (string) $q->answer,
                        'explanation' => (string) $q->explanation,
                    ];
                }
            }

            Yii::$app->session->set('quizFeedback_' . $module->id, [
                'score' => $score,
                'passMark' => (float) $module->pass_score_percent,
                'items' => $feedbackItems,
            ]);
            Yii::$app->session->setFlash(
                'warning',
                'Quiz not passed. Below are the correct answers and explanations for the questions you missed.'
            );
            return $this->redirect(['training/take', 'id' => $module->id]);
        }

        $quizFeedback = Yii::$app->session->get('quizFeedback_' . $module->id);

        return $this->render('take', [
            'module' => $module,
            'questions' => $questions,
            'enrolment' => $enrolment,
            'fileResources' => $fileResources,
            'hasFileResources' => $hasFileResources,
            'quizFeedback' => is_array($quizFeedback) ? $quizFeedback : null,
        ]);
    }

    private function userCanAccessModuleResources(int $moduleId, User $user): bool
    {
        if (TrainingModule::findActiveCatalogModuleForUser($moduleId, $user)) {
            return true;
        }
        return TrainingEnrolment::find()->where(['user_id' => (int) $user->id, 'module_id' => $moduleId])->exists();
    }
}
