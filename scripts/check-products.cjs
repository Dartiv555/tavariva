const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const baseUrl = (process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080').replace(/\/$/, '');

async function screenshot(page, file) {
  await page.evaluate(async () => {
    await Promise.all([...document.images].map((image) => {
      image.loading = 'eager';
      return image.decode().catch(() => {});
    }));
  });
  await page.screenshot({ path: file, fullPage: true });
}

(async () => {
  const project = path.resolve(__dirname, '..');
  const artifacts = process.env.TAVARIVA_TEST_ARTIFACTS || path.join(project, '.local');
  fs.mkdirSync(artifacts, { recursive: true });
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    page.setDefaultNavigationTimeout(90000);
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    let response = await page.goto(baseUrl + '/katalog');
    assert.equal(response.status(), 200, 'Catalog HTTP');
    await page.locator('.tv-product-card').first().waitFor();
    assert.equal(await page.locator('.tv-product-card').count(), 3, 'Three catalog cards');
    await page.locator('.tv-header-menu--account > summary').click();
    await page.locator('.tv-header-menu--account a[data-tv-auth-open]').first().click();
    await page.locator('#drupal-modal').waitFor();
    await page.locator('#drupal-modal input[name="name"]').waitFor();
    assert.ok(await page.locator('#drupal-modal input[name="pass"]').isVisible(), 'Account login dialog');
    await page.keyboard.press('Escape');
    await page.locator('[data-tv-catalog] > summary').click();
    assert.ok(await page.locator('[data-tv-catalog] .tv-menu__panel').isVisible(), 'Catalog mega menu');
    await page.keyboard.press('Escape');
    await screenshot(page, path.join(artifacts, 'catalog-desktop.png'));
    response = await page.goto(baseUrl + '/product/1');
    assert.equal(response.status(), 200, 'Product HTTP');
    await page.locator('.tv-product__purchase h1').waitFor();
    await screenshot(page, path.join(artifacts, 'product-desktop.png'));
    console.log('Desktop product and catalog screenshots saved.');
    const thumbs = page.locator('[data-tv-gallery-thumbnail]');
    assert.ok(await thumbs.count() >= 2, 'Multiple product photos');
    const nextPhoto = await thumbs.nth(1).getAttribute('data-tv-image-src');
    await thumbs.nth(1).click();
    assert.equal(await page.locator('.tv-product__visual [data-tv-gallery-main]:visible img').getAttribute('src'), nextPhoto, 'Gallery thumbnail switches photo');
    const download = page.locator('.tv-documents a').first();
    const pdf = await page.request.get(new URL(await download.getAttribute('href'), page.url()).href);
    assert.equal(pdf.status(), 200, 'PDF download');
    assert.ok((await pdf.body()).subarray(0, 5).toString() === '%PDF-', 'Real PDF file');
    const categoryUrl = await page.locator('.tv-product__breadcrumbs a').last().getAttribute('href');
    response = await page.goto(new URL(categoryUrl, page.url()).href);
    assert.equal(response.status(), 200, 'Category HTTP');
    assert.equal(await page.locator('.tv-product-card').count(), 1, 'Category contains only matching products');
    await page.goto(baseUrl + '/product/1');
    await page.locator('.tv-product__buy select').selectOption({ label: 'Srebrny' });
    await page.waitForFunction(() => document.querySelector('.tv-product__price')?.textContent.includes('529'));
    assert.match(await page.locator('.tv-product__codes').innerText(), /TV-TEST-001-SILVER/);
    assert.ok(await page.locator('.tv-product__purchase .tv-stock--out').isVisible(), 'Stock updates after variant switch');
    assert.ok(await page.locator('.tv-product__buy input[type=submit]').isDisabled(), 'Cannot add zero-stock variant');
    await page.locator('.tv-product__buy select').selectOption({ label: 'Grafitowy' });
    await page.waitForFunction(() => document.querySelector('.tv-product__price')?.textContent.includes('499'));
    assert.ok(await page.locator('.tv-product__buy input[type=submit]').isEnabled(), 'In-stock variant remains purchasable');
    await page.locator('.tv-product__buy input[type=submit]').click();
    await page.goto(baseUrl + '/cart');
    assert.match(await page.locator('main').innerText(), /Słuchawki bezprzewodowe/);
    for (const q of ['TV-TEST-002', '5901234123464']) {
      await page.goto(baseUrl + '/katalog?search=' + encodeURIComponent(q));
      assert.equal(await page.locator('.tv-product-card').count(), 1, 'Search by ' + q);
      assert.match(await page.locator('.tv-product-card h2').innerText(), /Ekspres/);
    }
    await page.goto(baseUrl + '/katalog?search=nieistniejacytowar999');
    assert.equal(await page.locator('.tv-product-card').count(), 0, 'No false matches');
    assert.ok(await page.locator('.tv-catalog-empty').isVisible(), 'Empty state');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(baseUrl + '/product/1');
    await screenshot(page, path.join(artifacts, 'product-mobile.png'));
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'No horizontal overflow on product');
    await page.goto(baseUrl + '/katalog');
    await screenshot(page, path.join(artifacts, 'catalog-mobile.png'));
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), 'No horizontal overflow on catalog');
    const adminPage = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    adminPage.setDefaultNavigationTimeout(90000);
    adminPage.on('pageerror', (error) => errors.push(error.message));
    const credentials = JSON.parse(fs.readFileSync(path.join(project, '.local/admin.json'), 'utf8'));
    await adminPage.goto(baseUrl + '/user/login');
    await adminPage.locator('input[name=name]').fill(credentials.username);
    await adminPage.locator('input[name=pass]').fill(credentials.password);
    await adminPage.locator('form#user-login-form input[type=submit]').click();
    await adminPage.goto(baseUrl + '/katalog');
    assert.ok(await adminPage.locator('.tv-admin-menu').isVisible(), 'Storefront admin menu');
    response = await adminPage.goto(baseUrl + '/product/1/edit');
    assert.equal(response.status(), 200, 'Product edit form');
    await adminPage.locator('.vertical-tabs__menu a').filter({ hasText: 'Zdjęcia i pliki' }).click();
    assert.ok(await adminPage.getByRole('button', { name: /Dodaj media|Add media/ }).count() >= 2, 'Image and document media-library widgets');
    await screenshot(adminPage, path.join(artifacts, 'product-edit.png'));
    await adminPage.getByRole('button', { name: /Dodaj media|Add media/ }).first().click();
    await adminPage.locator('#media-library-wrapper').waitFor();
    assert.ok(await adminPage.locator('#media-library-wrapper').isVisible(), 'Media library opens from product editor');
    await screenshot(adminPage, path.join(artifacts, 'media-library.png'));
    response = await adminPage.goto(baseUrl + '/admin/commerce/variants?search=5901234123464');
    assert.equal(response.status(), 200, 'Admin variant search');
    assert.match(await adminPage.locator('main').innerText(), /TV-TEST-002/);
    assert.doesNotMatch(await adminPage.locator('main').innerText(), /TV-TEST-001/);
    assert.deepEqual(errors, [], 'No uncaught JavaScript errors');
    console.log('PASS gallery, PDF, categories, variant AJAX, stock availability, cart, SKU/EAN search, media library, admin search and mobile layout.');
  } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });


