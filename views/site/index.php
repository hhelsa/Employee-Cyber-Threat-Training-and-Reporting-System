<?php

/** @var yii\web\View $this */

use yii\bootstrap5\Html;

$this->title = 'Strengthen security culture';
?>

<div class="ectvs-hero">
    <div class="container">
        <div class="row align-items-center gy-4">
            <div class="col-lg-7">
                <div class="ectvs-badge">Train: Report: Stay A head</div>
                <h1 class="display-5 mb-3">Your awareness is our organisation first line of defense.</h1>
                <p class="lead mb-4">
                    The system will equip you with the knowledge to recognize, report and respond to cyber threats.
                </p>
                <div class="d-flex flex-wrap">
                    <?= Html::a('Sign in', ['/site/login'], ['class' => 'btn btn-info btn-lg px-4']) ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ectvs-card p-4">
                    <h3 class="h5 text-white mb-3">What you can do</h3>
                    <ul class="list-unstyled mb-0 text-secondary">
                        <li class="mb-2"><span class="text-info me-2">&#10003;</span> Get access to resources and exercises tailored to your role</li>
                        <li class="mb-2"><span class="text-info me-2">&#10003;</span> Report cyber threats quickly and conveniently</li>
                        <li class="mb-2"><span class="text-info me-2">&#10003;</span> Stay informed through orgranization wide cyber alerts</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="features" class="ectvs-section">
    <div class="container">
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="p-4 h-100 bg-white rounded-3 shadow-sm border border-light">
                    <div class="ectvs-feature-icon">&#128218;</div>
                    <h3 class="h5">Cyber Training</h3>
                    <p class="text-muted small mb-0">Role specific resources, exercises and quizes with automated tracking and reporting.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 h-100 bg-white rounded-3 shadow-sm border border-light">
                    <div class="ectvs-feature-icon">&#128737;</div>
                    <h3 class="h5">Incident reporting</h3>
                    <p class="text-muted small mb-0">Report your concern in minutes and get an update once its resolved.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 h-100 bg-white rounded-3 shadow-sm border border-light">
                    <div class="ectvs-feature-icon">&#128200;</div>
                    <h3 class="h5">Visibility</h3>
                    <p class="text-muted small mb-0">Real time reports and dashboards</p>
                </div>
            </div>
        </div>
    </div>
</div>
