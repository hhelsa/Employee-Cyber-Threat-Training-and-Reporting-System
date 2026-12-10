<?php

/**
 * @var app\models\User $u
 */

use app\models\User;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$c = Yii::$app->controller->id;
$a = Yii::$app->controller->action->id;

$navActive = static function (string $key) use ($c, $a): string {
    $on = false;
    switch ($key) {
        case 'dashboard':
            $on = ($c === 'dashboard');
            break;
        case 'training':
            $on = ($c === 'training');
            break;
        case 'incident-report':
            $on = ($c === 'incident' && $a === 'report');
            break;
        case 'incident-my':
            $on = ($c === 'incident' && $a === 'my-reports');
            break;
        case 'team':
            $on = ($c === 'team');
            break;
        case 'admin':
            $on = ($c === 'admin' && $a === 'index');
            break;
        case 'admin-incidents':
            $on = ($c === 'admin' && $a === 'incidents');
            break;
        case 'admin-training':
            $on = ($c === 'admin' && ($a === 'training' || $a === 'training-edit' || $a === 'training-publish' || $a === 'training-unpublish' || $a === 'training-deactivate' || $a === 'training-quiz-add'));
            break;
        case 'admin-departments':
            $on = ($c === 'admin' && $a === 'departments');
            break;
        case 'admin-config':
            $on = ($c === 'admin' && $a === 'configuration');
            break;
        case 'threat-updates':
            $on = ($c === 'threat-update' && ($a === 'index' || $a === 'view'));
            break;
        case 'admin-threats':
            $on = ($c === 'threat-update');
            break;
        case 'my-certs':
        case 'admin-certs':
            $on = ($c === 'certificate');
            break;
        case 'my-sims':
            $on = ($c === 'email-simulation' && $a === 'my');
            break;
        case 'admin-sims':
            $on = ($c === 'email-simulation' && $a !== 'my');
            break;
        case 'profile':
            $on = ($c === 'profile');
            break;
    }
    return $on ? ' active' : '';
};

$items = [
    ['key' => 'profile', 'label' => 'My profile', 'url' => ['/profile/index'], 'icon' => 'bi-person-circle'],
];

if (!$u->isItStaff()) {
     $items[]=  ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => ['/dashboard/index'], 'icon' => 'bi-speedometer2'];
    $items[]=  ['key' => 'training', 'label' => 'Training Resources', 'url' => ['/training/index'], 'icon' => 'bi-journal-bookmark'];
    $items[] = ['key' => 'threat-updates', 'label' => 'Cyber Threat Updates',
        'url' => ['/threat-update/index'], 'icon' => 'bi-shield-fill-exclamation'];
    $items[] = ['key' => 'my-certs', 'label' => 'My Certificates',
        'url' => ['/certificate/index'], 'icon' => 'bi-patch-check'];
    $items[] = ['key' => 'my-sims', 'label' => 'Phishing Tests',
        'url' => ['/email-simulation/my'], 'icon' => 'bi-envelope-exclamation'];
    $items[]=  ['key' => 'incident-my', 'label' => 'Incident Reporting', 'url' => ['/incident/my-reports'], 'icon' => 'bi-journal-text'];
}

// if ($u->canSeeAdminDashboard()) {
//     $items[] = ['key' => 'admin', 'label' => 'Administration', 'url' => ['/admin/index'], 'icon' => 'bi-grid-1x2'];
// }
// if ($u->isDepartmentHead() || $u->isItStaff()) {
//     $items[] = ['key' => 'team', 'label' => 'Team overview', 'url' => ['/team/index'], 'icon' => 'bi-people'];
// }
if ($u->isItStaff()) {
    $items[]=  ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => ['/dashboard/index'], 'icon' => 'bi-speedometer2'];
    $items[] = ['key' => 'admin-training', 'label' => 'Training Resources', 'url' => ['/admin/training'], 'icon' => 'bi-journal-plus'];
    $items[] = ['key' => 'admin-incidents', 'label' => 'Incident Reporting', 'url' => ['/admin/incidents'], 'icon' => 'bi-inboxes'];
    $items[] = ['key' => 'admin-threats', 'label' => 'Threat Updates',
        'url' => ['/threat-update/admin'], 'icon' => 'bi-shield-fill-exclamation'];
    $items[] = ['key' => 'admin-sims', 'label' => 'Phishing Simulations',
        'url' => ['/email-simulation/index'], 'icon' => 'bi-envelope-exclamation-fill'];
    $items[] = ['key' => 'admin-certs', 'label' => 'Certificates',
        'url' => ['/certificate/index'], 'icon' => 'bi-patch-check-fill'];
    $items[] = ['key' => 'team', 'label' => 'User Management', 'url' => ['/team/index'], 'icon' => 'bi-people'];
    $items[] = ['key' => 'admin-departments', 'label' => 'Departments', 'url' => ['/admin/departments'], 'icon' => 'bi-diagram-3'];
}


?>
<div class="px-3 py-3 border-bottom border-secondary border-opacity-25">
    <?= Html::a(Html::encode(Yii::$app->name), Url::to(['/dashboard/index']), ['class' => 'text-white text-decoration-none fw-bold fs-5']) ?>
    <div class="small text-white-50 mt-1">Cyber Threat Training &amp; Reporting</div>
</div>
<ul class="nav flex-column ectvs-side-nav gap-1 px-2 py-3 flex-grow-1">
    <?php foreach ($items as $item): ?>
        <li class="nav-item">
            <?= Html::a(
                '<i class="bi ' . Html::encode($item['icon']) . ' me-2"></i><span>' . Html::encode($item['label']) . '</span>',
                Url::to($item['url']),
                [
                    'class' => 'nav-link ectvs-side-link' . $navActive($item['key']),
                    'encode' => false,
                ]
            ) ?>
        </li>
    <?php endforeach; ?>
</ul>
<div class="mt-auto px-3 pb-3 pt-2 border-top border-secondary border-opacity-25">
    <div class="small text-white-50 mb-1 text-truncate" title="<?= Html::encode($u->email) ?>">
        <?= Html::encode($u->name) ?>
    </div>
    <div class="small text-white-50 mb-3"><?= Html::encode(User::roleLabel($u->role)) ?></div>
    <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'd-grid']) ?>
    <?= Html::submitButton(
        '<i class="bi bi-box-arrow-right me-2"></i>Sign out',
        ['class' => 'btn btn-outline-light btn-sm', 'encode' => false]
    ) ?>
    <?= Html::endForm() ?>
</div>
