/**
 * Capture pemohon-only screenshots for the applicant user guide.
 */
const { chromium } = require('playwright-core');
const fs = require('fs');
const path = require('path');

const BASE = process.env.APP_URL || 'http://127.0.0.1:8000';
const OUT = path.join(__dirname, '..', 'docs', 'user-guide', 'screenshots', 'pemohon');
const CHROME = process.env.CHROME_PATH
  || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

async function shot(page, name, fullPage = false) {
  const file = path.join(OUT, `${name}.png`);
  await page.waitForTimeout(900);
  await page.screenshot({ path: file, fullPage });
  console.log('OK', name);
}

async function login(page, identifier, password) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[autocomplete="username"]', identifier);
  await page.fill('input[type="password"]', password);
  await Promise.all([
    page.waitForURL(/dashboard|pengajuan|profil/i, { timeout: 25000 }).catch(() => null),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForTimeout(1800);
}

async function main() {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch({ executablePath: CHROME, headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
  await shot(page, '01-beranda');

  await page.goto(`${BASE}/register`, { waitUntil: 'networkidle' });
  await shot(page, '02-register');

  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await shot(page, '03-login');

  await login(page, '101010', 'Password123!');

  await page.goto(`${BASE}/dashboard`, { waitUntil: 'networkidle' });
  await shot(page, '04-dashboard');

  await page.goto(`${BASE}/pengajuan`, { waitUntil: 'networkidle' });
  await shot(page, '05-pengajuan');

  await page.goto(`${BASE}/pengajuan/tambah`, { waitUntil: 'networkidle' });
  await shot(page, '06-pengajuan-tambah');

  // Try advance wizard if "Lanjut" visible and service cards exist
  const lanjut = page.getByRole('button', { name: /Lanjut/i });
  if (await lanjut.count()) {
    // step may already be jenis layanan for pemohon
    const serviceCard = page.locator('label').filter({ hasText: /Pengambilan Data|Penelitian/i }).first();
    if (await serviceCard.count()) {
      await serviceCard.click();
      await page.waitForTimeout(500);
      if (await lanjut.isEnabled().catch(() => true)) {
        await lanjut.click();
        await page.waitForTimeout(1200);
        await shot(page, '07-data-pengajuan');
      }
    }
  }

  await page.goto(`${BASE}/pembayaran`, { waitUntil: 'networkidle' });
  await shot(page, '08-pembayaran');

  await page.goto(`${BASE}/surat-izin`, { waitUntil: 'networkidle' });
  await shot(page, '09-surat-izin');

  await page.goto(`${BASE}/profil`, { waitUntil: 'networkidle' });
  await shot(page, '10-profil');

  // Open first application detail if any
  await page.goto(`${BASE}/pengajuan`, { waitUntil: 'networkidle' });
  const detail = page.locator('a[href*="/pengajuan/"]').filter({ hasNotText: /tambah|ubah/i }).first();
  if (await detail.count()) {
    await detail.click();
    await page.waitForLoadState('networkidle');
    await shot(page, '11-pengajuan-detail');
  }

  await browser.close();
  console.log('DONE', OUT);
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
