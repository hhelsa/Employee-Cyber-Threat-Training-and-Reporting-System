<?php

// Loads .env and defines YII_DEBUG / YII_ENV from APP_DEBUG / APP_ENV.
require __DIR__ . '/../config/bootstrap.php';

$config = require __DIR__ . '/../config/web.php';

(new yii\web\Application($config))->run();
