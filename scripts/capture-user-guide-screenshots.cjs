/**
 * Capture DIKLAT RSUD Daya UI screenshots for the user manual.
 * Uses system Chrome via playwright-core.
 */
const { chromium } = require('playwright-core');
const fs = require('fs');
const path = require('path');

const BASE = process.env.APP_URL || 'http://127.0.0.1:8000';
const OUT = path.join(__dirname, '..', 'docs', 'user-guide', 'screenshots');
const CHROME = process.env.CHROME_PATH
  || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

async function shot(page, name, fullPage = true) {
  const file = path.join(OUT, `${name}.png`);
  await page.waitForTimeout(800);
  await page.screenshot({ path: file, fullPage });
  console.log('OK', name);
}

async function login(page, identifier, password) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[wire\\:model="identifier"], input[autocomplete="username"]', identifier);
  await page.fill('input[type="password"]', password);
  await Promise.all([
    page.waitForURL(/dashboard|pengajuan|profil/i, { timeout: 20000 }).catch(() => null),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForTimeout(1500);
}

async function main() {
  fs.mkdirSync(OUT, { recursive: true });

  const browser = await chromium.launch({
    executablePath: CHROME,
    headless: true,
  });
  const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();

  // Public
  await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
  await shot(page, '01-beranda', false);

  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await shot(page, '02-login', false);

  await page.goto(`${BASE}/register`, { waitUntil: 'networkidle' });
  await shot(page, '03-register', false);

  // Staff (Super Admin)
  await login(page, 'superadmin', 'Password123!');
  await page.goto(`${BASE}/dashboard`, { waitUntil: 'networkidle' });
  await shot(page, '04-dashboard-petugas', false);

  const staffPages = [
    ['05-master-data', '/master-data'],
    ['06-pemohon', '/pemohon'],
    ['07-pengajuan', '/pengajuan'],
    ['08-pengajuan-tambah', '/pengajuan/tambah'],
    ['09-verifikasi-berkas', '/verifikasi-berkas'],
    ['10-penetapan-tarif', '/penetapan-tarif'],
    ['11-pembayaran', '/pembayaran'],
    ['12-verifikasi-pembayaran', '/verifikasi-pembayaran'],
    ['13-persetujuan', '/persetujuan'],
    ['14-laporan', '/laporan'],
    ['15-pengaturan', '/pengaturan'],
    ['16-manajemen-pengguna', '/manajemen-pengguna/pengguna'],
  ];

  for (const [name, url] of staffPages) {
    await page.goto(`${BASE}${url}`, { waitUntil: 'networkidle' });
    await shot(page, name, false);
  }

  // Try open first application detail if list has links
  await page.goto(`${BASE}/pengajuan`, { waitUntil: 'networkidle' });
  const appLink = page.locator('a[href*="/pengajuan/"]').filter({ hasNotText: /tambah|ubah/i }).first();
  if (await appLink.count()) {
    await appLink.click();
    await page.waitForLoadState('networkidle');
    await shot(page, '17-pengajuan-detail', false);
  }

  await page.goto(`${BASE}/persetujuan`, { waitUntil: 'networkidle' });
  const approvalLink = page.locator('a[href*="/persetujuan/"]').first();
  if (await approvalLink.count()) {
    await approvalLink.click();
    await page.waitForLoadState('networkidle');
    await shot(page, '18-persetujuan-detail', false);
  }

  await browser.close();
  console.log('DONE', OUT);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
