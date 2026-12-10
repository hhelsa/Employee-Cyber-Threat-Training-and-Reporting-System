// Regenerates the README screenshots from a freshly seeded instance.
//
//   docker compose down -v && docker compose up -d      # fresh demo data
//   npm i -D playwright && npx playwright install chromium
//   node docs/screenshots/capture.js http://localhost:8080 <tracking-token>
//
// <tracking-token>: any simulation_result.token, e.g.
//   docker compose exec db psql -U ectrts ectrts -tAc "select token from simulation_result limit 1"
const { chromium } = require('playwright');
const path = require('path');

const BASE = process.argv[2] || 'http://localhost:8080';
const TOKEN = process.argv[3] || '';
const OUT = __dirname;

async function shot(page, name, opts = {}) {
  await page.waitForLoadState('networkidle');
  await page.screenshot({ path: path.join(OUT, `${name}.png`), fullPage: !!opts.fullPage, clip: opts.clip });
  console.log('saved', name);
}

async function login(browser, username, password) {
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
  const page = await ctx.newPage();
  await page.goto(BASE + '/site/login');
  await page.fill('#loginform-username', username);
  await page.fill('#loginform-password', password);
  await Promise.all([page.waitForNavigation(), page.click('button[name=login-button]')]);
  // Hide the one-off "Welcome back" flash so screenshots stay clean.
  await page.goto(BASE + '/dashboard/index');
  return { ctx, page };
}

(async () => {
  const browser = await chromium.launch();

  // Login page
  {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
    const page = await ctx.newPage();
    await page.goto(BASE + '/site/login');
    await shot(page, '01-login');
    await ctx.close();
  }

  // Employee screens
  {
    const { ctx, page } = await login(browser, 'employee', 'Employee#2026!');
    await shot(page, '02-employee-dashboard');
    await page.goto(BASE + '/training/index');
    await shot(page, '04-training', { fullPage: true });

    await page.goto(BASE + '/training/catalog');
    const links = await page.locator('a[href*="/training/take"]').evaluateAll(as => as.map(a => ({
      href: a.getAttribute('href'), text: a.closest('.card, .list-group-item, tr, div')?.innerText || '' })));
    const take = links.find(l => /Passwords, MFA/.test(l.text)) || links[0];
    await page.goto(BASE + take.href.replace(BASE, ''));
    await page.locator('input[type=radio][value="blue-matooke-river-lamp-42"]').check();
    await page.locator('input[type=radio][value="Deny it and report it to IT Security"]').check();
    await shot(page, '05-quiz', { fullPage: true });

    await page.goto(BASE + '/certificate/index');
    await shot(page, '06-my-certificates');
    const view = await page.locator('a[href*="/certificate/view"]').first().getAttribute('href');
    await page.goto(BASE + view.replace(BASE, ''));
    await shot(page, '07-certificate');

    await page.goto(BASE + '/incident/report');
    await page.selectOption('#incidentreportform-category', 'smishing');
    await page.fill('#incidentreportform-description', 'SMS claiming a UGX 450,000 MoMo transfer was sent to me in error, asking me to send it back to 07XX XXX XXX.');
    await shot(page, '09-incident-report');

    await page.goto(BASE + '/threat-update/index');
    await shot(page, '14-threat-updates', { fullPage: true });

    await page.goto(BASE + '/email-simulation/my');
    await shot(page, '13-phishing-tests-employee');
    await ctx.close();
  }

  // IT admin screens
  {
    const { ctx, page } = await login(browser, 'itadmin', 'ItAdmin#2026!');
    await shot(page, '03-admin-dashboard', { fullPage: true });

    await page.goto(BASE + '/admin/incidents');
    await shot(page, '10-admin-incident-queue');
    const inc = await page.locator('a[href*="/incident/view"]').first().getAttribute('href');
    await page.goto(BASE + inc.replace(BASE, ''));
    await shot(page, '11-admin-incident-triage');

    await page.goto(BASE + '/email-simulation/index');
    await shot(page, '12a-phishing-campaigns');
    const results = await page.locator('tr', { hasText: 'HR bonus letter' }).locator('a:has-text("Results")').getAttribute('href');
    await page.goto(BASE + results.replace(BASE, ''));
    await shot(page, '12-phishing-results', { fullPage: true });

    await page.goto(BASE + '/threat-update/admin');
    await shot(page, '15-admin-threat-updates');
    await page.goto(BASE + '/certificate/index');
    await shot(page, '08b-admin-certificates');
    await ctx.close();
  }

  // Phishing click page, as the recipient sees it after clicking the email link
  if (TOKEN) {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
    const page = await ctx.newPage();
    await page.goto(`${BASE}/email-simulation/track?t=${TOKEN}`);
    await shot(page, '13b-phishing-click-page', { fullPage: true });
    await ctx.close();
  }

  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
