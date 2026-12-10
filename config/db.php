<?php

use app\components\Env;

/*
 * Database connection — configured from environment variables (see .env.example).
 *
 * Either set DATABASE_URL (e.g. the connection string from Neon/Render):
 *   postgresql://user:password@host:5432/dbname?sslmode=require
 * or the individual DB_* variables.
 */

$url = Env::get('DATABASE_URL');
if ($url !== null) {
    $parts = parse_url($url);
    parse_str($parts['query'] ?? '', $query);
    $host = $parts['host'] ?? 'localhost';
    $port = (string) ($parts['port'] ?? '5432');
    $name = ltrim($parts['path'] ?? '', '/');
    $user = isset($parts['user']) ? urldecode($parts['user']) : '';
    $password = isset($parts['pass']) ? urldecode($parts['pass']) : '';
    $sslmode = $query['sslmode'] ?? Env::get('DB_SSLMODE');
} else {
    $host = Env::get('DB_HOST', 'localhost');
    $port = Env::get('DB_PORT', '5432');
    $name = Env::get('DB_NAME', 'ectrts');
    $user = Env::get('DB_USER', 'postgres');
    $password = Env::get('DB_PASSWORD', '');
    $sslmode = Env::get('DB_SSLMODE');
}

$dsn = "pgsql:host={$host};port={$port};dbname={$name}";
if ($sslmode) {
    $dsn .= ";sslmode={$sslmode}";
}

return [
    'class' => 'yii\db\Connection',
    'dsn' => $dsn,
    'username' => $user,
    'password' => $password,
    'charset' => 'utf8',

    // Schema cache options (for production environment)
    'enableSchemaCache' => !YII_DEBUG,
    'schemaCacheDuration' => 3600,
    'schemaCache' => 'cache',
];
