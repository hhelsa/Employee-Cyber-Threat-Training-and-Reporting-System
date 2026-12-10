<?php

$db = require __DIR__ . '/db.php';
// Test database name — create an empty DB with the same engine as `db.php`.
if (preg_match('/dbname=([^;]+)/', $db['dsn'], $m)) {
    $db['dsn'] = str_replace('dbname=' . $m[1], 'dbname=yii2basic_test', $db['dsn']);
}

return $db;
