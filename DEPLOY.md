# Hosting a demo: Render + Neon

This puts ECTRTS online for a project presentation at no cost:

- **App:** a [Render](https://render.com) *web service* built from this repo's `Dockerfile`.
- **Database:** a free [Neon](https://neon.com) serverless PostgreSQL database.

The steps take about 15 minutes. You need a GitHub account with access to this repository.

## Free tiers at a glance (checked December 2026, verify before relying on them)

| | Render free web service | Neon free plan |
|---|---|---|
| Resources | 512 MB RAM, 0.1 CPU | Scales up to 2 CU while active |
| Monthly allowance | 750 instance-hours per workspace (enough for one service running all month) | 100 CU-hours compute per project; 1 GB storage per project; 5 GB egress |
| Idle behaviour | **Spins down after 15 minutes without traffic.** The next request wakes it in about a minute. | Compute scales to zero after 5 minutes idle and resumes on the next query |
| Persistence | **The local disk is wiped** on every restart, spin-down and redeploy | Data is kept; nothing is deleted when limits are hit |
| Not included | Cron jobs and background workers have no free plan | — |

Sources: [Render FAQ](https://render.com/docs/faq), [Render: do apps sleep?](https://render.com/articles/do-render-apps-sleep-or-have-cold-starts), [Render Docker hosting](https://render.com/hosting/docker), [Neon plans](https://neon.com/docs/introduction/plans) / [Neon free-plan limits](https://neon.com/faqs/free-plan-limits-and-quotas).

What this means for the demo:
- **Wake the app 2–3 minutes before presenting.** Open the URL and sign in once.
- Uploaded incident attachments and training files live on the container disk, so **they disappear when the service restarts**. Everything in the database (users, training, quizzes, certificates, incidents, campaigns) is kept in Neon. Certificate PDFs are generated on demand, so they always work.
- Scheduled campaigns need `php yii simulation/send-due` on a schedule, and Render has no free cron. Use the **Send now** button during the demo.

---

## 1. Create the database on Neon

1. Sign up at <https://console.neon.tech> (GitHub login works) and click **New project**.
2. Name it `ectrts`, choose **PostgreSQL 16** (or newer), and pick the region closest to your audience. For Uganda, the Europe regions are the nearest.
3. On the project dashboard, open **Connect**:
   - Database: `neondb` (the default is fine).
   - **Turn off "Connection pooling"**, so the host name does *not* contain `-pooler`. Yii's migrations and seeder work best over a direct connection.
   - Copy the connection string. It looks like:
     ```
     postgresql://neondb_owner:xxxxxxxx@ep-something-123456.eu-central-1.aws.neon.tech/neondb?sslmode=require
     ```
   Keep it private. This is your `DATABASE_URL`.

## 2. Create the web service on Render

### Option A: with the Blueprint (`render.yaml`, quickest)
1. Sign up at <https://dashboard.render.com> with GitHub.
2. **New → Blueprint** → select this repository → Render reads `render.yaml`.
3. When asked, paste the Neon connection string into **`DATABASE_URL`**. Leave `MAILER_DSN` empty for now (see step 4).
4. Click **Apply**.

### Option B: by hand
1. **New → Web Service** → connect this GitHub repository.
2. Language/Runtime: **Docker**. Render detects the `Dockerfile`. Branch: the branch you want to show.
3. Instance type: **Free**.
4. Under **Environment Variables**, add:

   | Key | Value |
   |---|---|
   | `DATABASE_URL` | your Neon connection string |
   | `APP_ENV` | `prod` |
   | `APP_DEBUG` | `false` |
   | `COOKIE_VALIDATION_KEY` | a long random string (PowerShell: `-join ((48..57)+(97..102) \| Get-Random -Count 64 \| % {[char]$_})`) |
   | `SEED_DEMO_DATA` | `true` |

5. Under **Advanced**, set **Health Check Path** to `/site/login`.
6. Click **Create Web Service**.

### What happens on deploy
The first build takes about 5–10 minutes. When the container starts, `docker/entrypoint.sh`:
1. waits for the database;
2. runs `php yii migrate --interactive=0`;
3. seeds the demo data, but only if the database is empty.

Your app is live at `https://<service-name>.onrender.com`. Sign in with the demo accounts from the [README](README.md#demo-accounts).

`APP_URL` is optional on Render: the app falls back to Render's own `RENDER_EXTERNAL_URL` when it builds links for emails.

## 3. Check it

- [ ] `/site/login` loads and `itadmin` / `ItAdmin#2026!` signs in.
- [ ] The admin dashboard shows the seeded numbers (incidents, training, phishing click rate).
- [ ] As `employee`, pass the *Passwords, MFA & Account Security* quiz, then **Download PDF** on the new certificate.
- [ ] Open `/certificate/verify` and paste a certificate code.

If something fails, open the service's **Logs** tab on Render. Start-up messages are prefixed with `[ectrts]`.

## 4. Email in the hosted demo (optional)

Without `MAILER_DSN`, emails are written to files inside the container, where you can't see them. That's fine for most of the demo, because the app works the same either way. To show the phishing-simulation emails and threat alerts arriving:

- Get SMTP credentials from an email-testing inbox service (e.g. Mailtrap) or any SMTP provider you already use. Check that provider's current free allowance.
- On Render, set `MAILER_DSN` to `smtp://USERNAME:PASSWORD@HOST:PORT` (URL-encode special characters in the password) and `MAIL_FROM` to a sender address the provider accepts.
- Redeploy. Simulation emails then contain tracking links pointing at your Render URL.

Keep `LOGIN_OTP=false` unless email delivery works. Otherwise nobody can sign in. For a live demo of the sign-in code you can set `LOGIN_OTP=true` **and** `DEMO_SHOW_OTP=true`, which shows the code on screen.

## 5. Resetting the demo data

To start again from clean demo data, open the Neon console → **SQL Editor** and run:

```sql
DROP SCHEMA public CASCADE;
CREATE SCHEMA public;
```

Then use **Manual Deploy → Restart service** on Render. The entrypoint re-creates the schema and re-seeds.

## Troubleshooting

| Symptom | Fix |
|---|---|
| "Database not reachable after 60 attempts" in the logs | Check `DATABASE_URL`: it must include `?sslmode=require`, and the Neon project must not be suspended (free compute allowance used up). |
| First page takes about a minute | That's the free-tier spin-down. Visit the URL a few minutes before presenting. |
| Links in emails point to `localhost` | Set `APP_URL` to your public `https://…onrender.com` address. |
| Uploaded attachments disappeared | Expected on the free plan: the local disk is wiped on restart. Use a paid instance with a persistent disk for real use. |
