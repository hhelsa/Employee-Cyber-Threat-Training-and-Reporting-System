<?php

/** @var yii\web\View $this */
/** @var string $content */

use app\assets\AppAsset;
use yii\bootstrap5\Html;

AppAsset::register($this);

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, shrink-to-fit=no']);
// $this->registerLinkTag(['rel' => 'icon', 'type' => 'image/x-icon', 'href' => Yii::getAlias('@web/favicon.ico')]);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <title><?= Html::encode($this->title) ?> — <?= Html::encode(Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body class="d-flex flex-column h-100 ectvs-public">
<?php $this->beginBody() ?>

<header>
    <nav class="navbar navbar-expand-md navbar-dark ectvs-navbar fixed-top">
        <div class="container">
            <?= Html::a(Html::encode(Yii::$app->name), Yii::$app->homeUrl, ['class' => 'navbar-brand']) ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ectvsPublicNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="ectvsPublicNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><?= Html::a('Sign in', ['/site/login'], ['class' => 'nav-link']) ?></li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main class="flex-shrink-0" style="padding-top: 72px;">
    <?= $content ?>
</main>

<footer class="ectvs-footer-public mt-auto">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <span>&copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->name) ?></span>
        <span>Employee Cyber Threat Vigilance System</span>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
