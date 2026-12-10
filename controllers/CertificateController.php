<?php
namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use app\models\Certificate;
use app\models\User;

/**
 * Employee Cyber Threat Training and Reporting System
 * CertificateController — view, download, verify, and revoke certificates.
 */
class CertificateController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // verify is publicly accessible (for certificate verification links)
                    ['allow' => true, 'actions' => ['verify'], 'roles' => ['?', '@']],
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'revoke' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Employee: visual showcase of all earned certificates.
     * IT Admin: view all certificates system-wide.
     */
    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        if ($user->isItStaff()) {
            $certificates = Certificate::find()
                ->with(['user', 'module'])
                ->orderBy(['issue_date' => SORT_DESC])
                ->all();
            $view = 'admin';
        } else {
            $certificates = Certificate::findActiveForUser((int) $user->id);
            $view = 'index';
        }

        return $this->render($view, [
            'certificates' => $certificates,
        ]);
    }

    /**
     * View a single certificate (owner or IT admin only).
     */
    public function actionView(int $id)
    {
        $cert = $this->findCertificateForCurrentUser($id);
        return $this->render('view', ['cert' => $cert]);
    }

    /**
     * Download certificate as PDF.
     * Requires: composer require mpdf/mpdf
     */
    public function actionDownload(int $id)
    {
        $cert = $this->findCertificateForCurrentUser($id);

        if (!$cert->isActive) {
            Yii::$app->session->setFlash('danger', 'This certificate has been revoked and cannot be downloaded.');
            return $this->redirect(['index']);
        }

        // mPDF generation — install via: composer require mpdf/mpdf
        if (!class_exists(\Mpdf\Mpdf::class)) {
            Yii::$app->session->setFlash('danger', 'PDF generation library not installed. Run: composer require mpdf/mpdf');
            return $this->redirect(['view', 'id' => $id]);
        }

        // mPDF's default temp dir is inside vendor/, which the web server cannot write to.
        $tempDir = Yii::getAlias('@runtime/mpdf');
        \yii\helpers\FileHelper::createDirectory($tempDir);

        $mpdf = new \Mpdf\Mpdf([
            'tempDir'     => $tempDir,
            'format'      => 'A4-L',
            'orientation' => 'L',
            'margin_top'  => 12,
            'margin_bottom' => 12,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);

        $html = $this->renderPartial('_pdf_template', ['cert' => $cert]);
        $mpdf->WriteHTML($html);

        $filename = 'certificate-' . $cert->certificate_code . '.pdf';
        $mpdf->Output($filename, \Mpdf\Output\Destination::DOWNLOAD);
        exit; // mPDF calls output directly
    }

    /**
     * Public verification endpoint: /certificate/verify?code=XXXXX
     */
    public function actionVerify(string $code = '')
    {
        $cert = null;
        if ($code !== '') {
            $cert = Certificate::find()
                ->where(['certificate_code' => strtoupper(trim($code))])
                ->with(['user', 'module'])
                ->one();
        }

        return $this->render('verify', [
            'cert' => $cert,
            'code' => $code,
        ]);
    }

    /**
     * IT Admin: revoke a certificate.
     */
    public function actionRevoke(int $id)
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        if (!$user->isItStaff()) {
            throw new ForbiddenHttpException('Only IT administrators can revoke certificates.');
        }

        $cert = Certificate::findOne($id);
        if (!$cert) {
            throw new NotFoundHttpException('Certificate not found.');
        }

        if ($cert->revoke((int) $user->id)) {
            Yii::$app->session->setFlash('success', 'Certificate revoked successfully.');
        } else {
            Yii::$app->session->setFlash('danger', 'Failed to revoke certificate.');
        }

        return $this->redirect(['index']);
    }

    private function findCertificateForCurrentUser(int $id): Certificate
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $cert = Certificate::find()
            ->where(['id' => $id])
            ->with(['user', 'module'])
            ->one();

        if (!$cert) {
            throw new NotFoundHttpException('Certificate not found.');
        }

        $isOwner = ((int) $cert->user_id === (int) $user->id);
        if (!$isOwner && !$user->isItStaff()) {
            throw new ForbiddenHttpException('You do not have permission to view this certificate.');
        }

        return $cert;
    }
}
