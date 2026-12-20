const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

(async () => {
  const base = process.env.TAVARIVA_TEST_URL;
  assert.equal(base, 'http://127.0.0.1:8081', 'Checkout order is only created on the isolated preview');
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    const response = await page.goto(base + '/product/2');
    assert.equal(response.headers()['x-tavariva-environment'], 'drupal12-preview', 'Preview environment marker');
    await page.locator('.tv-product__buy input[type=submit]').click();
    await page.goto(base + '/cart');
    await page.locator('input[data-drupal-selector="edit-checkout"]').click();
    const guest = page.locator('input[data-drupal-selector="edit-login-guest-continue"]');
    if (await guest.count()) { await guest.click(); }
    const output = process.env.TAVARIVA_TEST_ARTIFACTS;
    fs.mkdirSync(output, { recursive: true });
    fs.writeFileSync(path.join(output, 'checkout-form.html'), await page.content());
    console.log('Checkout stage:', new URL(page.url()).pathname);
    await page.locator('[name="contact_information[email]"]').fill('test-drupal12@tavariva.local');
    const emailConfirm = page.locator('[name="contact_information[email_confirm]"]');
    if (await emailConfirm.count()) await emailConfirm.fill('test-drupal12@tavariva.local');
    const payment = 'payment_information[add_payment_method]';
    await page.locator(`[name="${payment}[payment_details][number]"]`).fill('4111111111111111');
    await page.locator(`[name="${payment}[payment_details][expiration][month]"]`).selectOption('12');
    await page.locator(`[name="${payment}[payment_details][expiration][year]"]`).selectOption('2028');
    await page.locator(`[name="${payment}[payment_details][security_code]"]`).fill('123');
    for (const [field, value] of Object.entries({ given_name: 'Test', family_name: 'Drupal', address_line1: 'Testowa 1', postal_code: '00-001', locality: 'Warszawa' })) {
      await page.locator(`[name="${payment}[billing_information][address][0][address][${field}]"]`).fill(value);
    }
    await page.locator('form.commerce-checkout-flow input[type=submit][name=op]').click();
    await page.waitForURL(/\/review(?:\?|$)/);
    await page.screenshot({ path: path.join(output, 'checkout-review.png'), fullPage: true });
    const terms = page.locator('input[name="tv_terms[accept]"]');
    assert.equal(await terms.count(), 1, 'Required terms acceptance exists');
    assert.equal(await page.locator('form.commerce-checkout-flow input[type=submit][name=op]').inputValue(), 'Zamawiam i płacę');
    await terms.check();
    await page.locator('form.commerce-checkout-flow input[type=submit][name=op]').click();
    await page.waitForURL(/\/complete(?:\?|$)/);
    await page.screenshot({ path: path.join(output, 'checkout-complete.png'), fullPage: true });
    fs.writeFileSync(path.join(output, 'checkout-result.json'), JSON.stringify({ orderId: Number(new URL(page.url()).pathname.match(/checkout\/(\d+)/)[1]), completed: true }));
    console.log('PASS guest checkout, billing address, test card payment and order completion.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
