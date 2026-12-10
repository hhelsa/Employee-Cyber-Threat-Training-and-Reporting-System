<?php

use app\components\Env;

/*
 * Mailer shared by the web and console apps.
 *
 * MAILER_DSN set (e.g. smtp://mailpit:1025 in Docker, or a real SMTP provider)
 *   -> messages are delivered over SMTP.
 * MAILER_DSN empty
 *   -> messages are written to runtime/mail/*.eml (Yii file transport).
 */

$dsn = Env::get('MAILER_DSN');

return $dsn !== null
    ? [
        'class' => \yii\symfonymailer\Mailer::class,
        'viewPath' => '@app/mail',
        'useFileTransport' => false,
        'transport' => ['dsn' => $dsn],
    ]
    : [
        'class' => \yii\symfonymailer\Mailer::class,
        'viewPath' => '@app/mail',
        'useFileTransport' => true,
        'fileTransportPath' => '@runtime/mail',
    ];
