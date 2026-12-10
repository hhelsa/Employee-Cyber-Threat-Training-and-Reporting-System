<?php

/** @var yii\web\View $this */
/** @var string $content */

use app\assets\AppAsset;
use app\models\User;
use app\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Url;

AppAsset::register($this);

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, shrink-to-fit=no']);
$this->registerMetaTag(['name' => 'description', 'content' => $this->params['meta_description'] ?? '']);
$this->registerMetaTag(['name' => 'keywords', 'content' => $this->params['meta_keywords'] ?? '']);
// $this->registerLinkTag(['rel' => 'icon', 'type' => 'image/x-icon', 'href' => Yii::getAlias('@web/favicon.ico')]);

$isGuest = Yii::$app->user->isGuest;
$navItems = [];
if ($isGuest) {
    $navItems = [
        ['label' => 'Home', 'url' => ['/site/index']],
        ['label' => 'About', 'url' => ['/site/about']],
        ['label' => 'Contact', 'url' => ['/site/contact']],
        ['label' => 'Sign in', 'url' => ['/site/login']],
    ];
}

$bodyClass = $isGuest ? 'd-flex flex-column h-100' : 'h-100 ectvs-app';

?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <title><?= Html::encode($this->title) ?> — <?= Html::encode(Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body class="<?= Html::encode($bodyClass) ?>">
<?php $this->beginBody() ?>

<?php if ($isGuest): ?>

<header id="header">
    <?php
    NavBar::begin([
        'brandLabel' => Yii::$app->name,
        'brandUrl' => Yii::$app->homeUrl,
        'options' => ['class' => 'navbar-expand-md navbar-dark ectvs-navbar fixed-top'],
    ]);
    echo Nav::widget([
        'options' => ['class' => 'navbar-nav ms-auto'],
        'items' => $navItems,
        'encodeLabels' => false,
    ]);
    NavBar::end();
    ?>
</header>

<main id="main" class="flex-shrink-0 ectvs-main-fluid" role="main">
    <div class="container">
        <?php if (!empty($this->params['breadcrumbs'])): ?>
            <?= Breadcrumbs::widget(['links' => $this->params['breadcrumbs']]) ?>
        <?php endif ?>
        <?= Alert::widget() ?>
        <?= $content ?>
    </div>
</main>

<footer id="footer" class="mt-auto py-3 bg-light border-top">
    <div class="container">
        <div class="row text-muted small">
            <div class="col-md-6 text-center text-md-start">&copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->name) ?></div>
        </div>
    </div>
</footer>

<?php else: ?>
<?php
/** @var User $u */
$u = Yii::$app->user->identity;
$sidebar = $this->render('//layouts/_sidebar_nav', ['u' => $u]);
?>

<header class="ectvs-app-header navbar navbar-dark fixed-top">
    <div class="container-fluid px-2 px-lg-3 align-items-center">
        <button class="btn btn-outline-light btn-sm d-lg-none me-1 border-secondary" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#ectvsSidebarOffcanvas" aria-controls="ectvsSidebarOffcanvas"
                aria-label="Open menu">
            <i class="bi bi-list fs-4"></i>
        </button>
        <?= Html::a(Html::encode(Yii::$app->name), Url::to(['/dashboard/index']), ['class' => 'navbar-brand mb-0 me-auto']) ?>
        <span class="small text-white-50 text-truncate d-none d-md-inline" style="max-width: 14rem;" title="<?= Html::encode($u->email) ?>">
            <?= Html::encode($u->name) ?>
        </span>
    </div>
</header>

<div class="ectvs-app-shell">
    <aside class="ectvs-sidebar d-none d-lg-flex flex-column" aria-label="Main navigation">
        <?= $sidebar ?>
    </aside>

    <div class="offcanvas offcanvas-start text-bg-dark ectvs-offcanvas d-lg-none" tabindex="-1" id="ectvsSidebarOffcanvas"
         aria-labelledby="ectvsSidebarOffcanvasLabel">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <span class="offcanvas-title text-white" id="ectvsSidebarOffcanvasLabel">Menu</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column ectvs-offcanvas-body">
            <?= $sidebar ?>
        </div>
    </div>

    <div class="ectvs-main-area d-flex flex-column flex-grow-1">
        <main id="main" class="ectvs-main-inner flex-grow-1" role="main">
            <div class="container-fluid px-3 px-lg-4 py-4 flex-grow-1 d-flex flex-column">
                <?php if (!empty($this->params['breadcrumbs'])): ?>
                    <?= Breadcrumbs::widget([
                        'links' => $this->params['breadcrumbs'],
                        'options' => ['class' => 'breadcrumb mb-3'],
                    ]) ?>
                <?php endif ?>
                <?= Alert::widget() ?>
                <?= $content ?>
            </div>
        </main>
        <footer class="ectvs-app-footer py-3 px-3 px-lg-4 mt-auto">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
                <span>&copy; <?= date('Y') ?> <?= Html::encode(Yii::$app->name) ?></span>
            </div>
        </footer>
    </div>
</div>

<?php endif; ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
