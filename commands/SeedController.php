<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use app\models\Department;
use app\models\User;

/**
 * One-time demo data for ECTVS (PostgreSQL schema required).
 */
class SeedController extends Controller
{
    public function actionEctvs(): int
    {
        if (User::find()->count() > 0) {
            $this->stdout("Users already exist — skipping seed. Truncate tables first if you need a fresh seed.\n");
            return ExitCode::OK;
        }

        $depts = [
            ['Information Technology', 'IT'],
            ['Human Resources', 'HR'],
            ['Finance', 'FIN'],
            ['Operations', 'OPS'],
        ];
        foreach ($depts as [$name, $code]) {
            $d = new Department();
            $d->name = $name;
            $d->code = $code;
            if (!$d->save()) {
                $this->stderr('Department save failed: ' . json_encode($d->errors) . "\n");
                return ExitCode::UNSPECIFIED_ERROR;
            }
        }

        $itId = Department::find()->select('id')->where(['code' => 'IT'])->scalar();
        $hrId = Department::find()->select('id')->where(['code' => 'HR'])->scalar();

        $accounts = [
            ['employee', 'employee@ectvs.local', 'Alex Employee', 'Employee#2026!', User::ROLE_STAFF, $hrId],
            ['depthead', 'depthead@ectvs.local', 'Jordan Head', 'DeptHead#2026!', User::ROLE_DEPARTMENT_HEAD, $hrId],
            ['itadmin', 'itadmin@ectvs.local', 'Taylor IT', 'ItAdmin#2026!', User::ROLE_IT_ADMIN, $itId],
            ['superadmin', 'superadmin@ectvs.local', 'Sam Super', 'SuperAdmin#2026!', User::ROLE_IT_ADMIN, $itId],
        ];

        foreach ($accounts as [$username, $email, $name, $pass, $role, $deptId]) {
            $u = new User();
            $u->username = $username;
            $u->email = $email;
            $u->name = $name;
            $u->setPassword($pass);
            $u->role = $role;
            $u->status = User::STATUS_ACTIVE;
            $u->department_id = (int) $deptId;
            $u->failed_login_attempts = 0;
            if (!$u->save()) {
                $this->stderr("User {$username} save failed: " . json_encode($u->errors) . "\n");
                return ExitCode::UNSPECIFIED_ERROR;
            }
            $this->stdout("Created user: {$username} / {$pass}\n");
        }

        $this->stdout("Done. Sign in at /index.php?r=site/login then complete email OTP (check runtime/mails with file transport).\n");
        return ExitCode::OK;
    }
}
