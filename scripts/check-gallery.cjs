const { chromium } = require('../.local/browser/node_modules/playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base + '/product/1');
    // Dismiss optional consent so the test exercises the gallery underneath.
    const reject = page.getByRole('button', { name: 'Odrzuć opcjonalne', exact: true });
    if (await reject.isVisible()) await reject.click();
    const main = page.locator('[data-tv-gallery-main]:visible');
    const initialUrl = page.url();
    await main.click();
    const dialog = page.locator('.tv-lightbox');
    await dialog.waitFor({ state: 'visible' });
    assert.equal(page.url(), initialUrl);
    assert.equal(await dialog.locator('img').getAttribute('src'), await main.evaluate(el => el.href));
    await page.waitForFunction(() => document.querySelector('.tv-lightbox img').naturalWidth > 0);
    const first = await dialog.locator('img').getAttribute('src');
    await page.keyboard.press('ArrowRight');
    assert.notEqual(await dialog.locator('img').getAttribute('src'), first);
    await page.keyboard.press('ArrowLeft');
    assert.equal(await dialog.locator('img').getAttribute('src'), first);
    for (let i = 0; i < 6; i++) {
      await page.keyboard.press('Tab');
      assert.ok(await dialog.evaluate(el => el.contains(document.activeElement)), 'Focus remains inside modal');
    }
    await page.keyboard.press('Escape');
    assert.ok(!(await dialog.isVisible()));
    assert.ok(await main.evaluate(el => el === document.activeElement), 'Focus returns to opening link');
    await page.locator('[data-tv-gallery-thumbnail]').nth(1).click();
    await main.click();
    assert.equal(await dialog.locator('img').getAttribute('src'), await main.evaluate(el => el.href));
    await dialog.locator('.tv-lightbox__close').click();
    await page.locator('.tv-product__buy select').selectOption({ label: 'Srebrny' });
    await page.waitForFunction(() => document.querySelector('.tv-product__price').textContent.includes('529'));
    await main.click();
    assert.equal(await dialog.locator('img').getAttribute('src'), await main.evaluate(el => el.href), 'AJAX variant photo opens');
    await dialog.locator('.tv-lightbox__close').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await main.click();
    assert.ok(await dialog.evaluate(el => el.scrollWidth <= innerWidth), 'Mobile modal fits viewport');
    await dialog.locator('.tv-lightbox__next').click();
    await page.waitForFunction(() => document.querySelector('.tv-lightbox img').complete);
    await page.screenshot({ path: path.join(process.env.TAVARIVA_TEST_ARTIFACTS || '.local', 'gallery-lightbox-mobile.png') });
    await page.keyboard.press('Escape');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await main.click();
    await page.mouse.click(2, 2);
    assert.ok(!(await dialog.isVisible()), 'Backdrop closes modal');
    assert.ok(await page.evaluate(() => !document.documentElement.classList.contains('tv-lightbox-open')));
    assert.deepEqual(errors, []);
    console.log('PASS lightbox opening, originals, arrows, focus, Escape, backdrop, thumbnails, AJAX variant and mobile: ' + base);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
