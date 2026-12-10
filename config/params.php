<?php

use app\components\Env;

return [
    'adminEmail' => Env::get('ADMIN_EMAIL', 'admin@example.com'),
    'senderEmail' => Env::get('MAIL_FROM', 'noreply@ectrts.example'),
    'senderName' => 'ECTRTS',
    // Public base URL of the web app, used for absolute links built from console commands.
    // Render sets RENDER_EXTERNAL_URL automatically.
    'appUrl' => rtrim(Env::get('APP_URL', Env::get('RENDER_EXTERNAL_URL', 'http://localhost:8080')), '/'),
    // LOGIN_OTP=true: require the emailed 6-digit code after the password (off by default).
    'loginOtp' => Env::bool('LOGIN_OTP', false),
    // DEMO_SHOW_OTP=true: also show that code on screen (for live demos only).
    'demoShowOtp' => Env::bool('DEMO_SHOW_OTP', false),
];
