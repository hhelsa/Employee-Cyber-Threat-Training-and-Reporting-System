<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

/*
 * Cookie validation key: COOKIE_VALIDATION_KEY from the environment. If it is not set,
 * a random key is generated once and kept in runtime/ so local installs work out of the box.
 */
$cookieKey = \app\components\Env::get('COOKIE_VALIDATION_KEY');
if ($cookieKey === null) {
    $keyFile = dirname(__DIR__) . '/runtime/cookie-validation.key';
    if (!is_file($keyFile)) {
        @mkdir(dirname($keyFile), 0775, true);
        file_put_contents($keyFile, bin2hex(random_bytes(32)));
    }
    $cookieKey = trim((string) file_get_contents($keyFile));
}

$config = [
    'id' => 'ectrts',
    'name' => 'Employee Cyber Threat Training and Reporting System',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => $cookieKey,
            // Behind a TLS-terminating proxy (Render, etc.) trust X-Forwarded-* so absolute URLs use https.
            'trustedHosts' => ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '127.0.0.1'],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
            'loginUrl' => ['site/login'],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => require __DIR__ . '/mailer.php',
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
            ],
        ],
        
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    if (class_exists(\yii\debug\Module::class)) {
        $config['bootstrap'][] = 'debug';
        $config['modules']['debug'] = [
            'class' => \yii\debug\Module::class,
        ];
    }
    if (class_exists(\yii\gii\Module::class)) {
        $config['bootstrap'][] = 'gii';
        $config['modules']['gii'] = [
            'class' => \yii\gii\Module::class,
        ];
    }
}

return $config;
