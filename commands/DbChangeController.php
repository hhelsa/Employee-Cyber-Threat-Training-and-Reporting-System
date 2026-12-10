<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\db\Exception;
use yii\helpers\FileHelper;

class DbChangeController extends Controller
{
    private string $changePath = '@app/db-migrations/changes';
    private string $donePath   = '@app/db-migrations/done';
    private string $failedPath = '@app/db-migrations/failed';

    public function actionRun()
    {
        $db = Yii::$app->db;

        $this->ensureChangelogTableExists($db);

        FileHelper::createDirectory(Yii::getAlias($this->donePath));
        FileHelper::createDirectory(Yii::getAlias($this->failedPath));

        // Recursively find all .sql files
        $files = FileHelper::findFiles(Yii::getAlias($this->changePath), [
            'only' => ['*.sql'],
        ]);

        // Ensure deterministic execution order
        sort($files, SORT_STRING);


//        $files = FileHelper::findFiles(Yii::getAlias($this->changePath), [
//            'only' => ['*.sql'],
//            'sort' => true
//        ]);

        foreach ($files as $file) {
            $this->processFile($db, $file);
        }

        $this->stdout("Database changes completed.\n");
    }

    private function processFile($db, string $file)
    {
        $filename = basename($file);
        $sql      = file_get_contents($file);
        $checksum = hash('sha256', $sql);

        $exists = $db->createCommand(
            "SELECT 1 FROM dbchangelog WHERE checksum = :checksum"
        )->bindValue(':checksum', $checksum)->queryScalar();

        if ($exists) {
            $this->tryToMove($file, $filename);
            $this->stdout("SKIPPED: $filename\n");
            return;
        }

        $start = microtime(true);

        try {
            // Run without wrapping in a transaction so scripts can use their own BEGIN/COMMIT
            $db->pdo->exec($sql);

            $duration = (int)((microtime(true) - $start) * 1000);

            $db->createCommand()->insert('dbchangelog', [
                'change_name'        => $filename,
                'checksum'           => $checksum,
                'execution_time_ms'  => $duration,
                'status'             => 'SUCCESS'
            ])->execute();

            $this->tryToMove($file, $filename);
            $this->stdout("EXECUTED: $filename\n");

        } catch (\Throwable $e) {

//            $db->createCommand()->insert('dbchangelog', [
//                'change_name'   => $filename,
//                'checksum'      => $checksum,
//                'status'        => 'FAILED',
//                'error_message' => $e->getMessage()
//            ])->execute();

//            rename($file, Yii::getAlias($this->failedPath) . '/' . $filename);
            $this->stderr("FAILED: $filename. STOP and investigate!!!!\n");
            $this->stderr($e->getMessage() . "\n");
        }
    }

    private function ensureChangelogTableExists($db)
    {
        $exists = $db->schema->getTableSchema('dbchangelog', true);
        if ($exists) {
            return;
        }

        $db->createCommand("
            CREATE TABLE dbchangelog (
                id bigserial PRIMARY KEY,
                change_name VARCHAR NOT NULL,
                checksum varchar NOT NULL,
                executed_at TIMESTAMP NOT NULL DEFAULT now(),
                execution_time_ms INT NULL,
                status varchar NOT NULL,
                error_message TEXT NULL,
                UNIQUE (checksum)
            )
        ")->execute();
    }

    /**
     * @param string $file
     * @param string $filename
     * @return bool
     */
    private function tryToMove(string $file, string $filename): bool
    {
        //Only move if not dev mode
//        if (!YII_ENV_DEV) {
//            return rename($file, Yii::getAlias($this->donePath) . '/' . $filename.'-'.@date('Y-m-d H:i:s'));
//        }
        return false;

    }
}
