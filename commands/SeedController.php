<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Connection;
use app\models\Department;
use app\models\User;

/**
 * Demo data for the Employee Cyber Threat Training and Reporting System (PostgreSQL schema required).
 *
 *   php yii seed/ectvs   — core accounts (first run) + demo data (first run). Safe to re-run.
 *   php yii seed/demo    — only the demo data (training, incidents, simulations, threat updates).
 *
 * All people, emails and incidents are fictional. Demo employees use @demo.ectrts.test addresses.
 */
class SeedController extends Controller
{
    /** Password for every generated demo employee (the four core accounts keep their own). */
    public const DEMO_EMPLOYEE_PASSWORD = 'Employee#2026!';

    private Connection $db;

    public function init()
    {
        parent::init();
        $this->db = Yii::$app->db;
        mt_srand(2026); // deterministic "random" demo data
    }

    public function actionEctvs(): int
    {
        if (User::find()->count() > 0) {
            $this->stdout("Users already exist — skipping core accounts.\n");
        } else {
            $code = $this->seedCoreAccounts();
            if ($code !== ExitCode::OK) {
                return $code;
            }
        }
        return $this->actionDemo();
    }

    public function actionDemo(): int
    {
        if ((int) $this->db->createCommand('SELECT COUNT(*) FROM training_module')->queryScalar() > 0) {
            $this->stdout("Training modules already exist — skipping demo data.\n");
            return ExitCode::OK;
        }

        $tx = $this->db->beginTransaction();
        try {
            $this->seedDepartmentsAndEmployees();
            $modules = $this->seedTraining();
            $this->seedEnrolments($modules);
            $this->seedIncidents();
            $this->seedSimulations();
            $this->seedThreatUpdates($modules);
            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            $this->stderr('Demo seed failed: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("Demo data created.\n");
        return ExitCode::OK;
    }

    // ─── Core accounts (unchanged from the original seeder) ──────────────────

    private function seedCoreAccounts(): int
    {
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
        return ExitCode::OK;
    }

    // ─── Departments + fictional employees ───────────────────────────────────

    private function seedDepartmentsAndEmployees(): void
    {
        foreach ([
            ['Customer Care', 'CC'],
            ['Agent Network', 'AGN'],
            ['Mobile Financial Services', 'MFS'],
        ] as [$name, $code]) {
            if (!Department::find()->where(['code' => $code])->exists()) {
                $this->db->createCommand()->insert('department', ['name' => $name, 'code' => $code])->execute();
            }
        }

        // Fictional people. Emails use the reserved .test domain.
        $people = [
            ['Grace', 'Nakato', 'CC', User::ROLE_STAFF],
            ['Brian', 'Ssempala', 'CC', User::ROLE_STAFF],
            ['Esther', 'Achieng', 'CC', User::ROLE_DEPARTMENT_HEAD],
            ['Ronald', 'Okello', 'AGN', User::ROLE_STAFF],
            ['Patience', 'Namubiru', 'AGN', User::ROLE_STAFF],
            ['Isaac', 'Mugisha', 'AGN', User::ROLE_STAFF],
            ['Sarah', 'Atim', 'FIN', User::ROLE_STAFF],
            ['Daniel', 'Kato', 'FIN', User::ROLE_STAFF],
            ['Joan', 'Nansubuga', 'FIN', User::ROLE_DEPARTMENT_HEAD],
            ['Moses', 'Tumusiime', 'MFS', User::ROLE_STAFF],
            ['Ruth', 'Akello', 'MFS', User::ROLE_STAFF],
            ['Peter', 'Wasswa', 'OPS', User::ROLE_STAFF],
            ['Agnes', 'Nalwoga', 'OPS', User::ROLE_STAFF],
            ['Hellen', 'Auma', 'HR', User::ROLE_STAFF],
        ];
        foreach ($people as [$first, $last, $deptCode, $role]) {
            $username = strtolower($first . '.' . $last);
            if (User::find()->where(['username' => $username])->exists()) {
                continue;
            }
            $u = new User();
            $u->username = $username;
            $u->email = $username . '@demo.ectrts.test';
            $u->firstname = $first;
            $u->lastname = $last;
            $u->name = $first . ' ' . $last;
            $u->setPassword(self::DEMO_EMPLOYEE_PASSWORD);
            $u->role = $role;
            $u->status = User::STATUS_ACTIVE;
            $u->department_id = (int) Department::find()->select('id')->where(['code' => $deptCode])->scalar();
            $u->failed_login_attempts = 0;
            $u->created_at = $this->daysAgo(mt_rand(120, 400));
            if (!$u->save()) {
                throw new \RuntimeException("User {$username}: " . json_encode($u->errors));
            }
        }
        $this->stdout('Demo employees: ' . count($people) . ' (password ' . self::DEMO_EMPLOYEE_PASSWORD . ")\n");
    }

    // ─── Training modules + quizzes ──────────────────────────────────────────

    /** @return array<string, int> module key => id */
    private function seedTraining(): array
    {
        $adminId = $this->userId('itadmin');
        $modules = [
            'phishing' => [
                'title' => 'Spotting Phishing & Smishing at MTN MoMo',
                'description' => "Fraudsters impersonate MoMo, banks and senior managers by email and SMS to steal PINs and float.\n"
                    . "Learn the warning signs: look-alike sender domains, urgency, requests for PINs or OTPs, and links that do not go to an official MTN domain.\n"
                    . "Always report suspicious messages through the Incident Reporting page.",
                'minutes' => 15, 'pass' => 75, 'award' => 'Phishing Spotter', 'points' => 50, 'depts' => [],
                'questions' => [
                    ['An email from "MoMo Security" asks you to confirm your back-office PIN within 24 hours. What should you do?',
                        ['Reply with the PIN so the account is not blocked', 'Click the link and check the page looks genuine', 'Do not click — report it as phishing', 'Forward it to colleagues to warn them'],
                        'Do not click — report it as phishing',
                        'MTN MoMo never asks for a PIN by email. Urgency plus a credential request is a classic phishing pattern — report it.'],
                    ['Which sender address is most likely to be a phishing attempt?',
                        ['it.servicedesk@mtn.co.ug', 'security@mtn-momo-verify.example', 'hr@mtn.co.ug', 'noreply@mtn.co.ug'],
                        'security@mtn-momo-verify.example',
                        'Look-alike domains that add words such as "verify" or "support" are common in phishing.'],
                    ['"Smishing" is phishing delivered through…',
                        ['Social media', 'SMS text messages', 'Phone calls', 'USB drives'],
                        'SMS text messages',
                        'Smishing = SMS phishing, e.g. fake "reversal" messages asking customers to send money back.'],
                    ['Before clicking a link in an email you should…',
                        ['Hover over it to check the real destination', 'Click quickly before it expires', 'Open it on your phone instead', 'Disable your antivirus'],
                        'Hover over it to check the real destination',
                        'Hovering shows the actual URL, which often differs from the text shown in the email.'],
                ],
            ],
            'pin' => [
                'title' => 'Protecting Customer PINs & Social Engineering',
                'description' => "Social engineers call or message staff pretending to be customers, agents or managers.\n"
                    . "This module covers verification procedures, never sharing PINs/OTPs, and how to escalate unusual requests.",
                'minutes' => 12, 'pass' => 70, 'award' => 'PIN Guardian', 'points' => 40, 'depts' => [],
                'questions' => [
                    ['A caller claiming to be a customer asks you to read out the OTP just sent to their phone. You should…',
                        ['Read it out to help the customer', 'Refuse — staff never need a customer\'s OTP', 'Send it by SMS instead', 'Ask your supervisor to read it'],
                        'Refuse — staff never need a customer\'s OTP',
                        'OTPs and PINs belong only to the customer. A request for them is a red flag for fraud.'],
                    ['Which of these is a social engineering technique?',
                        ['Pretexting', 'Encryption', 'Patching', 'Backups'],
                        'Pretexting',
                        'Pretexting means inventing a believable story to get information or access.'],
                    ['A "senior manager" on WhatsApp urgently asks you to reverse a transaction. What is the safest next step?',
                        ['Do it immediately to avoid trouble', 'Verify through a known phone number or in person', 'Ask for their staff ID by WhatsApp', 'Ignore all messages from managers'],
                        'Verify through a known phone number or in person',
                        'Always verify unusual requests via a separate, trusted channel.'],
                ],
            ],
            'passwords' => [
                'title' => 'Passwords, MFA & Account Security',
                'description' => "Strong, unique passphrases and multi-factor authentication stop most account takeovers.\n"
                    . "Learn how to create passphrases, why password reuse is dangerous, and how to respond to unexpected MFA prompts.",
                'minutes' => 10, 'pass' => 70, 'award' => 'Account Defender', 'points' => 30, 'depts' => [],
                'questions' => [
                    ['Which is the strongest password?',
                        ['Momo2026!', 'P@ssw0rd', 'blue-matooke-river-lamp-42', 'Kampala123'],
                        'blue-matooke-river-lamp-42',
                        'Long passphrases of unrelated words are both strong and memorable.'],
                    ['You receive an MFA prompt you did not request. You should…',
                        ['Approve it to stop the notifications', 'Deny it and report it to IT Security', 'Ignore it', 'Turn off MFA'],
                        'Deny it and report it to IT Security',
                        'Unexpected MFA prompts often mean someone already has your password.'],
                    ['Re-using your work password on other websites is risky because…',
                        ['It is against the law', 'A breach of any site exposes your work account', 'It slows down your laptop', 'It disables MFA'],
                        'A breach of any site exposes your work account',
                        'Attackers try leaked passwords on other services ("credential stuffing").'],
                ],
            ],
            'insider' => [
                'title' => 'Insider Threats & Data Protection',
                'description' => "Customer data is protected under Uganda's Data Protection and Privacy Act, 2019.\n"
                    . "Recognise insider-threat warning signs, handle customer records correctly and report data leakage early.",
                'minutes' => 15, 'pass' => 75, 'award' => 'Data Protector', 'points' => 50, 'depts' => [],
                'questions' => [
                    ['Which Ugandan law governs the handling of customer personal data?',
                        ['Computer Misuse Act, 2011', 'Data Protection and Privacy Act, 2019', 'Electronic Transactions Act, 2011', 'Companies Act, 2012'],
                        'Data Protection and Privacy Act, 2019',
                        'The Data Protection and Privacy Act, 2019 sets out how personal data must be collected, stored and shared.'],
                    ['A colleague is copying customer lists to a personal USB drive. This is…',
                        ['Normal backup practice', 'A possible insider threat that should be reported', 'Fine if they work late', 'Only a problem for IT'],
                        'A possible insider threat that should be reported',
                        'Unauthorised copying of customer data is a key insider-threat indicator.'],
                    ['What is the best way to share a customer statement with an authorised colleague?',
                        ['Personal Gmail', 'WhatsApp', 'Approved internal systems', 'Printed copy left on a desk'],
                        'Approved internal systems',
                        'Only approved systems keep an audit trail and protect data in transit.'],
                ],
            ],
            'simswap' => [
                'title' => 'Detecting SIM-Swap Fraud',
                'description' => "SIM-swap fraud lets criminals take over a customer's number and empty their wallet.\n"
                    . "For Customer Care and Agent Network staff: verification steps, red flags and escalation.",
                'minutes' => 12, 'pass' => 80, 'award' => 'SIM-Swap Stopper', 'points' => 60,
                'depts' => ['CC', 'AGN'],
                'questions' => [
                    ['A customer requests a SIM replacement but cannot answer the security questions and is in a hurry. You should…',
                        ['Process it to keep the queue moving', 'Follow full verification and escalate if in doubt', 'Ask a colleague to approve it', 'Give them a temporary SIM'],
                        'Follow full verification and escalate if in doubt',
                        'Urgency plus failed verification is a strong SIM-swap indicator.'],
                    ['Which sign may indicate a SIM swap has happened to a customer?',
                        ['Their phone suddenly loses network service', 'Their battery drains faster', 'They receive more promotional SMS', 'Their data bundle expires'],
                        'Their phone suddenly loses network service',
                        'Sudden loss of service often means the number has been moved to another SIM.'],
                    ['After a confirmed SIM-swap fraud you should…',
                        ['Close the ticket', 'Report it as an incident immediately', 'Wait for the customer to call back', 'Delete the call notes'],
                        'Report it as an incident immediately',
                        'Fast reporting lets the fraud team freeze the wallet and trace the funds.'],
                ],
            ],
        ];

        $ids = [];
        $order = 0;
        foreach ($modules as $key => $m) {
            $this->db->createCommand()->insert('training_module', [
                'title' => $m['title'],
                'description' => $m['description'],
                'content_type' => 'mixed',
                'status' => 'active',
                'estimated_duration_minutes' => $m['minutes'],
                'pass_score_percent' => $m['pass'],
                'award_title' => $m['award'],
                'award_points' => $m['points'],
                'created_by' => $adminId,
                'created_at' => $this->daysAgo(150 - 10 * $order++),
            ])->execute();
            $id = (int) $this->db->getLastInsertID('training_module_id_seq');
            $ids[$key] = $id;

            foreach ($m['depts'] as $code) {
                $this->db->createCommand()->insert('training_module_department', [
                    'module_id' => $id,
                    'department_id' => $this->deptId($code),
                ])->execute();
            }
            foreach ($m['questions'] as $i => [$text, $options, $answer, $explanation]) {
                $this->db->createCommand()->insert('quiz_question', [
                    'module_id' => $id,
                    'question_text' => $text,
                    'options' => new \yii\db\JsonExpression($options),
                    'answer' => $answer,
                    'explanation' => $explanation,
                    'display_order' => $i,
                ])->execute();
            }
        }
        $this->stdout('Training modules: ' . count($ids) . "\n");
        return $ids;
    }

    // ─── Enrolments, quiz attempts, certificates ─────────────────────────────

    private function seedEnrolments(array $modules): void
    {
        $targeted = (new \yii\db\Query())->select(['module_id', 'department_id'])->from('training_module_department')->all();
        $moduleDepts = [];
        foreach ($targeted as $row) {
            $moduleDepts[(int) $row['module_id']][] = (int) $row['department_id'];
        }

        $users = User::find()->where(['!=', 'role', User::ROLE_IT_ADMIN])->orderBy('id')->all();
        $certs = 0;
        foreach ($users as $user) {
            foreach ($modules as $key => $moduleId) {
                if (isset($moduleDepts[$moduleId]) && !in_array((int) $user->department_id, $moduleDepts[$moduleId], true)) {
                    continue;
                }

                // Fixed story for the demo employee so the walkthrough is predictable.
                if ($user->username === 'employee') {
                    $plan = ['phishing' => 'completed', 'pin' => 'completed', 'passwords' => 'in_progress', 'insider' => 'assigned'][$key] ?? null;
                    if ($plan === null) {
                        continue;
                    }
                } else {
                    $r = mt_rand(1, 100);
                    $plan = $r <= 58 ? 'completed' : ($r <= 72 ? 'in_progress' : ($r <= 90 ? 'assigned' : 'overdue'));
                }

                $assignedDaysAgo = mt_rand(40, 110);
                $due = $plan === 'overdue' ? $this->dateDaysAgo(mt_rand(3, 20)) : $this->dateDaysAhead(mt_rand(5, 40));
                $row = [
                    'user_id' => $user->id,
                    'module_id' => $moduleId,
                    'status' => $plan,
                    'assigned_at' => $this->daysAgo($assignedDaysAgo),
                    'due_at' => $due,
                    'attempts' => 0,
                ];
                $attempts = [];
                if ($plan === 'completed') {
                    $failedFirst = mt_rand(1, 100) <= 25;
                    $doneDaysAgo = mt_rand(2, $assignedDaysAgo - 1);
                    if ($failedFirst) {
                        $attempts[] = [mt_rand(30, 60), false, $doneDaysAgo + 2];
                    }
                    $score = [75, 80, 100, 100, 100][mt_rand(0, 4)];
                    $attempts[] = [$score, true, $doneDaysAgo];
                    $row += ['started_at' => $this->daysAgo($doneDaysAgo + 3), 'completed_at' => $this->daysAgo($doneDaysAgo), 'score' => $score];
                } elseif ($plan === 'in_progress') {
                    $score = [33.33, 50, 66.67][mt_rand(0, 2)];
                    $attempts[] = [$score, false, mt_rand(1, 10)];
                    $row += ['started_at' => $this->daysAgo(12), 'score' => $score];
                }
                $row['attempts'] = count($attempts);
                if ($attempts) {
                    $row['last_attempt_at'] = $this->daysAgo(min(array_column($attempts, 2)));
                }
                $this->db->createCommand()->insert('training_enrolment', $row)->execute();
                $enrolmentId = (int) $this->db->getLastInsertID('training_enrolment_id_seq');

                foreach ($attempts as [$score, $passed, $daysAgo]) {
                    $this->db->createCommand()->insert('quiz_attempt', [
                        'enrolment_id' => $enrolmentId,
                        'answers' => new \yii\db\JsonExpression(new \stdClass()),
                        'score_percent' => $score,
                        'passed' => $passed,
                        'created_at' => $this->daysAgo($daysAgo),
                    ])->execute();
                }

                if ($plan === 'completed') {
                    $cert = \app\models\Certificate::generate((int) $user->id, $moduleId);
                    if ($cert) {
                        $cert->updateAttributes(['issue_date' => substr($row['completed_at'], 0, 10), 'created_at' => $row['completed_at']]);
                        $certs++;
                    }
                    $title = (string) $this->db->createCommand('SELECT award_title FROM training_module WHERE id = :id', [':id' => $moduleId])->queryScalar();
                    $points = (int) $this->db->createCommand('SELECT award_points FROM training_module WHERE id = :id', [':id' => $moduleId])->queryScalar();
                    $this->db->createCommand()->insert('user_award', [
                        'user_id' => $user->id, 'module_id' => $moduleId, 'title' => $title, 'points' => $points,
                        'awarded_at' => $row['completed_at'],
                    ])->execute();
                }
            }
        }

        // One revoked certificate so the admin certificate list shows both states.
        $revokeId = $this->db->createCommand(
            "SELECT c.id FROM certificate c JOIN \"user\" u ON u.id = c.user_id WHERE u.username = 'daniel.kato' ORDER BY c.id LIMIT 1"
        )->queryScalar();
        if ($revokeId) {
            $this->db->createCommand()->update('certificate', [
                'status' => 'revoked', 'revoked_at' => $this->daysAgo(3), 'revoked_by' => $this->userId('itadmin'),
            ], ['id' => $revokeId])->execute();
        }
        $this->stdout("Enrolments seeded; certificates issued: {$certs}\n");
    }

    // ─── Incident reports ────────────────────────────────────────────────────

    private function seedIncidents(): void
    {
        $admin = $this->userId('itadmin');
        // [reporter, category, description, days ago, final status, admin note]
        $incidents = [
            ['employee', 'phishing', 'Received an email from "MoMo Security" (security@momo-alerts.example) asking me to confirm my back-office PIN via a link. I did not click it. Screenshot attached in my notes.', 2, 'open', null],
            ['employee', 'suspicious_link', 'A WhatsApp message from an unknown number shared a "staff bonus portal" link that redirects to a non-MTN domain.', 9, 'open', null],
            ['employee', 'smishing', 'SMS on my work phone claiming a reversal of UGX 450,000 was sent to me in error and asking me to send it back to another number.', 34, 'closed', 'Confirmed smishing campaign. Sender number reported to the fraud team and blocked network-wide.'],
            ['grace.nakato', 'credential_theft', 'Customer called reporting that someone logged into their MoMo app after they shared an OTP with a caller claiming to be from Customer Care.', 5, 'open', null],
            ['ronald.okello', 'smishing', 'Several agents in the Kawempe cluster received SMS asking them to "update float limits" via a short link.', 12, 'closed', 'Link taken down with the hosting provider; alert issued to all agents through Threat Updates.'],
            ['sarah.atim', 'whaling', 'Email appearing to come from the CEO asked me to urgently process a supplier payment and keep it confidential. Sender domain was mtn-executive-mail.example.', 21, 'closed', 'Business email compromise attempt. Domain blocked at the mail gateway. Finance reminded of the call-back procedure.'],
            ['daniel.kato', 'malware', 'Laptop became very slow and antivirus flagged "invoice_Q3.pdf.exe" from a supplier email.', 16, 'closed', 'Device isolated and re-imaged. No lateral movement found. Supplier notified that their account was compromised.'],
            ['moses.tumusiime', 'unauthorized_access', 'Noticed a login to the MFS reporting dashboard under my account at 02:14 while I was asleep.', 4, 'open', null],
            ['peter.wasswa', 'data_leakage', 'A spreadsheet with agent float balances was shared to a personal Gmail address by mistake.', 27, 'closed', 'Recipient confirmed deletion in writing. DLP rule added for agent float exports. Logged under the Data Protection and Privacy Act process.'],
            ['patience.namubiru', 'insider_threat', 'A temporary staff member was photographing customer KYC forms on their personal phone.', 7, 'open', null],
            ['hellen.auma', 'other', 'Unknown USB flash drive found plugged into a shared printer in the HR office.', 45, 'closed', 'Drive analysed in sandbox — contained no malware (lost by a visitor). Reminder sent about USB policy.'],
            ['isaac.mugisha', 'phishing', 'Email claiming my mailbox is full with a "release messages" button pointing to a fake Outlook page.', 1, 'open', null],
            ['ruth.akello', 'credential_theft', 'I typed my network password into a page from an "IT password expiry" email before realising it was fake.', 19, 'closed', 'Password reset forced, MFA sessions revoked, no suspicious activity found afterwards. User enrolled in phishing refresher.'],
            ['agnes.nalwoga', 'malware', 'Pop-ups on the Operations kiosk PC asking to install a "browser update".', 3, 'open', null],
        ];

        foreach ($incidents as $i => [$username, $category, $description, $daysAgo, $status, $note]) {
            $occurred = $this->daysAgo($daysAgo, 9 + ($i % 8));
            $ref = 'INC-' . date('Ymd', strtotime($occurred)) . '-' . strtoupper(substr(md5('demo-incident-' . $i), 0, 8));
            $this->db->createCommand()->insert('incident_report', [
                'reference_number' => $ref,
                'user_id' => $this->userId($username),
                'category' => $category,
                'description' => $description,
                'occurred_at' => $occurred,
                'status' => $status,
                'created_at' => $occurred,
            ])->execute();
            $reportId = (int) $this->db->getLastInsertID('incident_report_id_seq');

            if ($status === 'closed') {
                $this->db->createCommand()->insert('incident_status_log', [
                    'report_id' => $reportId,
                    'from_status' => 'open',
                    'to_status' => 'closed',
                    'changed_by' => $admin,
                    'notes' => $note,
                    'created_at' => $this->daysAgo(max(0, $daysAgo - mt_rand(1, 4))),
                ])->execute();
            }
        }
        $this->stdout('Incident reports: ' . count($incidents) . " (all 10 categories, open and closed)\n");
    }

    // ─── Phishing simulation campaigns ───────────────────────────────────────

    private function seedSimulations(): void
    {
        $admin = $this->userId('itadmin');
        $campaigns = [
            // name, template, departments, sent days ago (null = scheduled), click %, report %
            ['Q3 2026 — MoMo PIN reset lure', 'momo_pin_reset', ['CC', 'AGN', 'FIN', 'MFS'], 70, 38, 22],
            ['Q4 2026 — HR bonus letter lure (all staff)', 'hr_bonus_letter', ['HR', 'FIN', 'OPS', 'CC', 'AGN', 'MFS'], 12, 17, 41],
            ['Finance — CEO urgent float transfer', 'ceo_urgent_payment', ['FIN'], null, 0, 0],
        ];

        foreach ($campaigns as [$name, $template, $deptCodes, $sentDaysAgo, $clickPct, $reportPct]) {
            $scheduled = $sentDaysAgo === null;
            $this->db->createCommand()->insert('simulation_campaign', [
                'name' => $name,
                'template' => $template,
                'send_at' => $scheduled ? $this->daysAhead(2) : $this->daysAgo($sentDaysAgo),
                'status' => $scheduled ? 'scheduled' : 'completed',
                'created_by' => $admin,
                'created_at' => $this->daysAgo(($sentDaysAgo ?? 0) + 3),
                'sent_at' => $scheduled ? null : $this->daysAgo($sentDaysAgo),
            ])->execute();
            $campaignId = (int) $this->db->getLastInsertID('simulation_campaign_id_seq');

            $deptIds = array_map(fn($c) => $this->deptId($c), $deptCodes);
            foreach ($deptIds as $deptId) {
                $this->db->createCommand()->insert('simulation_campaign_department', [
                    'campaign_id' => $campaignId, 'department_id' => $deptId,
                ])->execute();
            }
            if ($scheduled) {
                continue;
            }

            $recipients = User::find()
                ->where(['department_id' => $deptIds, 'status' => User::STATUS_ACTIVE])
                ->andWhere(['!=', 'role', User::ROLE_IT_ADMIN])
                ->orderBy('id')
                ->all();
            foreach ($recipients as $user) {
                $clicked = mt_rand(1, 100) <= $clickPct;
                $reported = mt_rand(1, 100) <= ($clicked ? 15 : $reportPct);
                if ($user->username === 'employee') {
                    // The demo employee clicked the bonus-letter lure — visible on their "Phishing Tests" page.
                    $clicked = true;
                    $reported = false;
                }
                $sentAt = $this->daysAgo($sentDaysAgo);
                $this->db->createCommand()->insert('simulation_result', [
                    'campaign_id' => $campaignId,
                    'user_id' => $user->id,
                    'token' => Yii::$app->security->generateRandomString(40),
                    'sent_at' => $sentAt,
                    'clicked' => $clicked,
                    'clicked_at' => $clicked ? $this->hoursAfter($sentAt, mt_rand(1, 30)) : null,
                    'self_reported' => $reported,
                    'reported_at' => $reported ? $this->hoursAfter($sentAt, mt_rand(1, 48)) : null,
                    'created_at' => $sentAt,
                ])->execute();
            }
        }
        $this->stdout("Phishing simulations: 2 completed with results, 1 scheduled\n");
    }

    // ─── Threat updates ──────────────────────────────────────────────────────

    private function seedThreatUpdates(array $modules): void
    {
        $admin = $this->userId('itadmin');
        $updates = [
            ['SIM-swap fraud ring targeting agents in Kampala',
                "Fraudsters are visiting agents with forged national IDs to request SIM replacements for high-value wallets, then draining them within minutes.\n\n"
                . "What to do:\n- Apply full verification for every SIM replacement, no exceptions.\n- Be suspicious of customers who are in a hurry or cannot answer security questions.\n- Report any attempt immediately under Incident Reporting → Credential Theft.",
                'AGN', 'simswap', 'published', 6],
            ['Fake "reversal" SMS campaign (smishing)',
                "Customers and staff are receiving SMS claiming money was sent to them by mistake and asking for it to be sent back.\n\n"
                . "Genuine reversals are processed by MoMo, never by asking the recipient to send money. Do not respond; report the sender number.",
                null, 'phishing', 'published', 15],
            ['WhatsApp impersonation of senior managers',
                "Attackers are creating WhatsApp accounts using photos of MTN senior managers and asking staff for urgent payments or gift-card purchases.\n\n"
                . "Verify any unusual request by calling the manager on a known number. Never move money based on a chat message alone.",
                null, 'pin', 'published', 24],
            ['Malicious "payslip" attachments targeting Finance',
                "Emails titled \"Your updated payslip\" carry .pdf.exe attachments that install remote-access malware.\n\n"
                . "Finance staff: open payslips only from the HR portal. Report any such email with the Phishing category.",
                'FIN', 'insider', 'published', 40],
            ['QR-code phishing at merchant points (draft)',
                "Reports of fake QR stickers placed over genuine MoMo Pay merchant codes. Preparing guidance for Agent Network and Customer Care.",
                null, 'phishing', 'draft', 1],
            ['Fake "MTN Staff Survey" credential page',
                "A fake staff survey collected network passwords in August. The site has been taken down; this alert is kept for reference.",
                null, 'passwords', 'archived', 110],
        ];
        foreach ($updates as [$title, $description, $deptCode, $moduleKey, $status, $daysAgo]) {
            $this->db->createCommand()->insert('threat_update', [
                'title' => $title,
                'description' => $description,
                'department_id' => $deptCode ? $this->deptId($deptCode) : null,
                'training_module_id' => $modules[$moduleKey] ?? null,
                'created_by' => $admin,
                'created_at' => $this->daysAgo($daysAgo),
                'status' => $status,
            ])->execute();
        }
        $this->stdout('Threat updates: ' . count($updates) . " (4 published, 1 draft, 1 archived)\n");
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function userId(string $username): int
    {
        $id = User::find()->select('id')->where(['username' => $username])->scalar();
        if (!$id) {
            throw new \RuntimeException("Seed user {$username} not found");
        }
        return (int) $id;
    }

    private function deptId(string $code): int
    {
        $id = Department::find()->select('id')->where(['code' => $code])->scalar();
        if (!$id) {
            throw new \RuntimeException("Department {$code} not found");
        }
        return (int) $id;
    }

    private function daysAgo(int $days, ?int $hour = null): string
    {
        $ts = strtotime("-{$days} days");
        if ($hour !== null) {
            $ts = strtotime(date('Y-m-d', $ts) . sprintf(' %02d:%02d:00', $hour, mt_rand(0, 59)));
        }
        return date('Y-m-d H:i:s', $ts);
    }

    private function daysAhead(int $days): string
    {
        return date('Y-m-d 09:00:00', strtotime("+{$days} days"));
    }

    private function dateDaysAgo(int $days): string
    {
        return date('Y-m-d', strtotime("-{$days} days"));
    }

    private function dateDaysAhead(int $days): string
    {
        return date('Y-m-d', strtotime("+{$days} days"));
    }

    private function hoursAfter(string $datetime, int $hours): string
    {
        return date('Y-m-d H:i:s', strtotime($datetime) + $hours * 3600);
    }
}
