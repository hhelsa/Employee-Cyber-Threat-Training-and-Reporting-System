<?php

/** @var yii\web\View $this */

use yii\bootstrap5\Html;

$this->title = 'System configuration';
$this->params['breadcrumbs'][] = $this->title;
?>

<h1 class="h2 mb-3"><?= Html::encode($this->title) ?></h1>
<div class="alert alert-warning border-0">
    <strong>IT admin</strong> — global policies, integrations, and retention settings will be managed here.
    This screen is a placeholder while those controls are implemented.
</div>
<p class="text-muted"><?= Html::a('← Back to admin overview', ['/admin/index']) ?></p>
