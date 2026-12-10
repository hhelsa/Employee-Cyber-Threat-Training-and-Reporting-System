<?php

/*
 * Shared bootstrap for web/index.php and ./yii: load .env, then define YII_DEBUG / YII_ENV
 * from APP_DEBUG / APP_ENV (defaults: debug on, dev).
 */

use app\components\Env;

require __DIR__ . '/../vendor/autoload.php';

Env::load(dirname(__DIR__));

defined('YII_DEBUG') or define('YII_DEBUG', Env::bool('APP_DEBUG', true));
defined('YII_ENV') or define('YII_ENV', Env::get('APP_ENV', 'dev'));

require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
