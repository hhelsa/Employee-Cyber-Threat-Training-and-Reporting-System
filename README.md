# Employee Cyber Threat Training and Reporting System (ECTRTS)

A web platform that trains employees to recognise cyber threats, tests them with simulated phishing, and gives them a fast, structured way to report incidents. It was built as a final-year project for **MTN Mobile Money (MoMo) Uganda**.

> Formerly ECTVS (Employee Cyber Threat Vigilance System). Database objects and CSS classes still use the `ectvs` prefix.

![IT admin dashboard](docs/screenshots/03-admin-dashboard.png)

---

## Why this system?

Mobile money runs on trust, and most attacks against it go through **people** rather than systems:

- **Phishing and smishing:** fake "MoMo Security" emails and "reversal" SMS messages trick staff and customers into giving away PINs or sending money.
- **SIM-swap fraud:** criminals take over a customer's number and empty the wallet within minutes.
- **Whaling / business email compromise:** messages that impersonate executives push staff into urgent float transfers.
- **Insider threats and data leakage:** these put customer data at risk under Uganda's *Data Protection and Privacy Act, 2019*.

Annual slide-deck training doesn't change behaviour. ECTRTS turns awareness into a continuous loop:

```
 Learn  ──►  Get tested  ──►  Report  ──►  IT responds and publishes threat updates  ──►  Learn …
(training    (phishing        (incident    (triage, status updates, alerts linked
 + quizzes)   simulations)     reports)     to the relevant training)
```

IT Security can measure each step: completion and pass rates, phishing click and report rates by department, and the incident queue.

---

## Features by role

### Employee (staff and department heads)
| Feature | Description |
|---|---|
| **Dashboard** | Personal KPIs: assigned, attempted, pending and overdue training; incidents raised. |
| **Training resources** | Learning cards with overall progress, a module catalogue filtered by department, and downloadable materials. |
| **Quizzes** | Multiple-choice quizzes with a pass mark. Failed attempts show the correct answers with explanations. |
| **Certificates** | Issued **automatically** when a quiz is passed. Shown as visual cards, downloadable as a PDF, and verifiable publicly by code. |
| **Cyber threat updates** | Alerts published by IT, targeted to the whole company or one department and linked to recommended training. Employees also receive them by email. |
| **Phishing tests** | Shows the simulated phishing emails the employee received and what they did. A suspicious email can be reported from here. |
| **Incident reporting** | Report form with 10 threat categories (phishing, smishing, whaling, insider threat, malware, credential theft, suspicious link, data leakage, unauthorised access, other). Up to 5 attachments, an email confirmation with a reference number, and "My reports" with status history. |

### IT administrator
| Feature | Description |
|---|---|
| **Admin dashboard** | Organisation-wide KPIs: incidents, training completion, quiz pass rate, phishing click and report rates, recent campaigns. |
| **Training management** | Create, edit, publish and deactivate modules. Target departments, set pass marks and awards, upload files, write quiz questions. |
| **Incident triage** | Queue of all reports. Open or close each one with a required reason (kept in the status log); the reporter is notified by email. |
| **Phishing simulations** | Create campaigns from MoMo-themed templates (PIN reset, password expiry, HR bonus letter, CEO urgent payment), target departments, then schedule or **send now**. Results show sent, clicked, click rate and self-reported, per department and per employee. |
| **Threat updates** | Draft → publish (emails affected employees) → archive. |
| **Certificates** | All issued certificates, PDF download, revocation. |
| **User management and departments** | Create users, reset passwords, activate or deactivate accounts, manage departments. |

### How a phishing simulation works
1. The admin creates a campaign (template, target departments, send time) and sends it.
2. Each recipient gets an email with a **unique tracking link** and a "Report phishing" link.
3. **Clicking** the link records the click and opens a red-flag analysis page that explains what the employee missed.
4. **Reporting** the email, from the link or from the *Phishing Tests* page, is recorded as a self-report, which is the behaviour we want.
5. The admin sees the click and report rates per campaign and per department.

---

## Screenshots

| | |
|---|---|
| **Sign in**<br>![Login](docs/screenshots/01-login.png) | **Employee dashboard**<br>![Employee dashboard](docs/screenshots/02-employee-dashboard.png) |
| **My training**<br>![Training](docs/screenshots/04-training.png) | **Taking a quiz**<br>![Quiz](docs/screenshots/05-quiz.png) |
| **My certificates**<br>![Certificates](docs/screenshots/06-my-certificates.png) | **Certificate (PDF)**<br>![Certificate PDF](docs/screenshots/08-certificate-pdf.png) |
| **Certificate detail**<br>![Certificate](docs/screenshots/07-certificate.png) | **Admin: all certificates**<br>![Admin certificates](docs/screenshots/08b-admin-certificates.png) |
| **Report an incident**<br>![Incident report](docs/screenshots/09-incident-report.png) | **Admin: incident queue**<br>![Incident queue](docs/screenshots/10-admin-incident-queue.png) |
| **Admin: incident triage**<br>![Incident triage](docs/screenshots/11-admin-incident-triage.png) | **Admin: phishing campaigns**<br>![Campaigns](docs/screenshots/12a-phishing-campaigns.png) |
| **Admin: campaign results**<br>![Campaign results](docs/screenshots/12-phishing-results.png) | **After clicking a simulated phishing link**<br>![Click page](docs/screenshots/13b-phishing-click-page.png) |
| **Employee: phishing tests**<br>![Phishing tests](docs/screenshots/13-phishing-tests-employee.png) | **Cyber threat updates**<br>![Threat updates](docs/screenshots/14-threat-updates.png) |
| **Admin: threat updates**<br>![Admin threat updates](docs/screenshots/15-admin-threat-updates.png) | |

To regenerate the screenshots, run `docs/screenshots/capture.js` against a freshly seeded instance. Instructions are at the top of the file.

---

## Tech stack

| Layer | Technology |
|---|---|
| Language / framework | PHP 8.2, [Yii 2](https://www.yiiframework.com/) (MVC) |
| Database | PostgreSQL 16 (enums, JSONB, identity columns) |
| UI | Bootstrap 5 and Bootstrap Icons (served locally, no CDN), server-rendered views |
| Email | Symfony Mailer via `yii2-symfonymailer`. SMTP in Docker ([Mailpit](https://mailpit.axllent.org/) locally), file transport otherwise |
| PDF | [mPDF](https://mpdf.github.io/) for certificates |
| Runtime | Docker: PHP 8.2 + Apache, PostgreSQL 16, Mailpit |

## Architecture overview

```mermaid
flowchart LR
    B[Browser<br/>employee / IT admin] -->|HTTPS| A[Apache + PHP 8.2<br/>web/index.php]
    A --> C[Controllers<br/>Dashboard · Training · Certificate · Incident<br/>ThreatUpdate · EmailSimulation · Admin · Team]
    C --> M[Models / ActiveRecord]
    M --> DB[(PostgreSQL)]
    C --> V[Views<br/>Bootstrap 5]
    C --> MAIL[Mailer] --> SMTP[(Mailpit / SMTP)]
    C --> PDF[mPDF] --> B
    CLI[Console: php yii<br/>migrate · seed · simulation/send-due] --> M
```

```
assets/          asset bundles (CSS/JS, Bootstrap Icons)
commands/        console commands: SeedController (demo data), SimulationController (scheduled sends), DbChangeController
components/      Env (.env loader), CyberMigrationHelper (runs the SQL migration scripts), OTP helper
config/          web/console config; db.php, mailer.php and params.php read environment variables
controllers/     one controller per feature area
db-migrations/   original SQL schema scripts (001–006), executed by the Yii migrations
docker/          container entrypoint (install → wait for DB → migrate → seed → Apache)
mail/            email templates (incl. the simulated phishing email)
migrations/      Yii migrations, applied in order with `php yii migrate`
models/          ActiveRecord models and forms
views/           server-rendered pages, grouped by controller
web/             public document root (index.php, css/)
```

**Main tables:** `department`, `"user"`, `training_module` (+ `quiz_question`, `training_enrolment`, `quiz_attempt`, `user_award`, `certificate`), `incident_report` (+ `incident_status_log`, `incident_attachment`), `simulation_campaign` (+ `simulation_campaign_department`, `simulation_result`), `threat_update`.

**Security notes:**
- Passwords are hashed with bcrypt via Yii Security, and accounts lock after 5 failed sign-ins.
- An optional second step emails a 6-digit code (`LOGIN_OTP=true`).
- All forms are CSRF-protected.
- Role checks happen in every controller, not just in the menu.
- Each phishing recipient gets an unguessable random token, so links can't be enumerated.
- Secrets come from environment variables. `.env` is git-ignored.

---

## Running locally

### Option A: Docker (recommended)

Requirements: [Docker Desktop](https://www.docker.com/products/docker-desktop/) and Git.

```powershell
git clone https://github.com/hhelsa/Employee-Cyber-Threat-Training-and-Reporting-System.git
cd Employee-Cyber-Threat-Training-and-Reporting-System
Copy-Item .env.example .env     # optional: the defaults work as-is with Docker
docker compose up --build
```

The first start builds the image, waits for PostgreSQL, runs all migrations and seeds the demo data. This takes a few minutes. Then open:

| What | URL |
|---|---|
| The app | http://localhost:8080 |
| Mailpit (every email the app sends) | http://localhost:8025 |

Useful commands:

```powershell
docker compose logs -f app                       # watch start-up / errors
docker compose exec app php yii simulation/send-due   # send scheduled phishing campaigns
docker compose down                              # stop (data is kept)
docker compose down -v                           # stop AND wipe the database (re-seeds on next start)
```

If port 8080 or 5432 is already in use, set `APP_PORT` or `DB_PORT_HOST` in `.env`.

### Option B: without Docker (Windows PowerShell)

Requirements:
- **PHP 8.2+** with the `pdo_pgsql`, `pgsql`, `gd`, `mbstring`, `fileinfo`, `intl` and `zip` extensions enabled in `php.ini`.
- **Composer**.
- **PostgreSQL 14+**.

```powershell
# 1. Get the code and dependencies
git clone https://github.com/hhelsa/Employee-Cyber-Threat-Training-and-Reporting-System.git
cd Employee-Cyber-Threat-Training-and-Reporting-System
composer install

# 2. Create the database (adjust the user if yours differs)
psql -U postgres -c "CREATE DATABASE ectrts;"

# 3. Configure: copy the example and set DB_USER / DB_PASSWORD to your local Postgres login
Copy-Item .env.example .env
notepad .env

# 4. Create the schema and demo data
php yii migrate --interactive=0
php yii seed/ectvs

# 5. Run the built-in web server
php -S localhost:8080 -t web
```

Open http://localhost:8080. Without `MAILER_DSN`, emails are written to `runtime\mail\*.eml` (open them with Outlook or any text editor).

---

## Demo accounts

| Role | Username | Password |
|---|---|---|
| Employee (Human Resources) | `employee` | `Employee#2026!` |
| Department head (Human Resources) | `depthead` | `DeptHead#2026!` |
| IT administrator | `itadmin` | `ItAdmin#2026!` |
| IT administrator (second account) | `superadmin` | `SuperAdmin#2026!` |
| Any generated employee, e.g. `grace.nakato`, `sarah.atim` | see **User Management** | `Employee#2026!` |

All demo people, emails and incidents are **fictional**. Generated employees use `@demo.ectrts.test` addresses.

**Suggested demo walkthrough:**
1. Sign in as `employee`. Show the dashboard, then **Training Resources** → **Browse Catalog** → *Passwords, MFA & Account Security* → pass the quiz. The certificate is issued automatically; download the PDF.
2. **Incident Reporting** → **Report Incident** → pick a category from the 10 threat types and submit.
3. Sign in as `itadmin` → **Incident Reporting** → open the new report → close it with a reason.
4. **Phishing Simulations** → *Finance — CEO urgent float transfer* → **Send now**. In Mailpit, open one of the emails and click the link to see the red-flag page. Back in the app, the results update.
5. **Threat Updates** → publish the draft. Mailpit shows the notification emails.

### Configuration reference

All settings live in environment variables. See [`.env.example`](.env.example) for the full list.

| Variable | Purpose |
|---|---|
| `DATABASE_URL` or `DB_HOST`/`DB_PORT`/`DB_NAME`/`DB_USER`/`DB_PASSWORD` | PostgreSQL connection |
| `COOKIE_VALIDATION_KEY` | Cookie signing key. Auto-generated into `runtime/` if empty |
| `APP_URL` | Public URL, used in email links |
| `APP_ENV` / `APP_DEBUG` | `dev`/`true` locally, `prod`/`false` when hosted |
| `MAILER_DSN` | SMTP DSN (e.g. `smtp://mailpit:1025`). Empty = write to `runtime/mail` |
| `LOGIN_OTP` / `DEMO_SHOW_OTP` | Require the emailed sign-in code / also show it on screen |
| `SEED_DEMO_DATA` | Docker only: seed demo data on first start |

## Hosting a demo online

See [DEPLOY.md](DEPLOY.md): a Render web service built from the Dockerfile, plus a free Neon PostgreSQL database.

---

## Credits

Final-year project: *Employee Cyber Threat Training and Reporting System* for MTN Mobile Money Uganda.

| Name | Role / contribution |
|---|---|
| _[Team member 1]_ | _[e.g. project lead, backend]_ |
| _[Team member 2]_ | _[e.g. frontend / UI]_ |
| _[Team member 3]_ | _[e.g. database, testing]_ |
| _[Team member 4]_ | _[e.g. documentation, research]_ |

**Supervisor:** _[name]_ · **Institution:** _[university / faculty]_ · **Year:** 2026

Built on the [Yii 2 Basic Project Template](https://github.com/yiisoft/yii2-app-basic) (BSD-3-Clause, see `LICENSE.md`).
