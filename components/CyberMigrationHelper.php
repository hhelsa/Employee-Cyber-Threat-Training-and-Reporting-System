<?php

namespace app\components;

use yii\db\Connection;
use yii\db\Exception as DbException;

/**
 * Runs SQL scripts from {@see getCyberSqlBasePath()} (PostgreSQL).
 */
final class CyberMigrationHelper
{
    /**
     * Execute a file from `db-migrations/changes/cyber/` (e.g. `001.sql`).
     *
     * Strips a leading `BEGIN;` / trailing `COMMIT;` so the script runs inside Yii's migration transaction.
     *
     * @throws DbException
     */
    public static function executePostgreSqlFile(Connection $db, string $filename): void
    {
        if ($db->driverName !== 'pgsql') {
            throw new DbException('ECTVS SQL migrations require PostgreSQL (pdo_pgsql).');
        }

        $path = self::getCyberSqlBasePath() . '/' . ltrim($filename, '/');
        if (!is_readable($path)) {
            throw new DbException('Migration SQL file not found or not readable: ' . $path);
        }

        $sql = file_get_contents($path);
        $sql = trim((string) $sql);
        $sql = trim(preg_replace('/^\s*BEGIN\s*;\s*/i', '', $sql));
        $sql = trim(preg_replace('/\s*COMMIT\s*;\s*$/i', '', $sql));

        if ($sql === '') {
            throw new DbException('Migration SQL file is empty: ' . $path);
        }

        $db->open();
        $pdo = $db->pdo;
        if ($pdo === null) {
            throw new DbException('Database connection could not be opened.');
        }

        $result = $pdo->exec($sql);
        if ($result === false) {
            $error = $pdo->errorInfo();
            throw new DbException(
                'SQL execution failed: ' . ($error[2] ?? 'unknown error'),
                (int) ($error[1] ?? 0)
            );
        }
    }

    public static function getCyberSqlBasePath(): string
    {
        return \Yii::getAlias('@app/db-migrations/changes/cyber');
    }
}
