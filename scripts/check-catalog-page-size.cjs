const {chromium} = require('../.local/browser/node_modules/playwright-core');
const assert = require('node:assert/strict');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';

(async () => {
  const browser = await chromium.launch({executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true});
  try {
    const page = await browser.newPage({viewport: {width: 1440, height: 1000}});
    page.setDefaultTimeout(60000);
    page.setDefaultNavigationTimeout(90000);
    await page.route('**/*', route => route.request().resourceType() === 'image' ? route.abort() : route.continue());
    await page.goto(base + '/katalog', {waitUntil: 'domcontentloaded'});
    const selector = '.tv-catalog-page-size select[name=items_per_page]';
    await page.waitForSelector('.tv-catalog--ajax ' + selector);
    assert.deepEqual(await page.locator(selector + ' option').evaluateAll(options => options.map(option => option.value)), ['16', '32', '64', '100']);
    assert.equal(await page.locator(selector).inputValue(), '16');
    assert.equal(await page.locator('.view-content .tv-product-card').count(), 16);
    const category = await page.locator('.tv-product-card__meta a').first().getAttribute('href');
    await page.evaluate(() => { window.tvPageSizeTest = true; });
    async function choose(size) {
      await page.locator(selector).selectOption(String(size));
      await page.waitForFunction(size => {
        const view = document.querySelector('.tv-faceted-catalog');
        return new URL(location.href).searchParams.get('items_per_page') === String(size)
          && view && !view.classList.contains('is-loading')
          && view.querySelectorAll('.view-content .tv-product-card').length === size;
      }, size);
      assert.equal(await page.evaluate(() => window.tvPageSizeTest), true, 'Page size should change through AJAX');
    }
    await choose(32);
    await page.locator('.pager__item--next a').click();
    await page.waitForFunction(() => new URL(location.href).searchParams.get('page') === '1' && !document.querySelector('.tv-faceted-catalog').classList.contains('is-loading'));
    assert.equal(await page.locator(selector).inputValue(), '32');
    assert.equal(await page.locator('.view-content .tv-product-card').count(), 32);
    await choose(64);
    assert.equal(new URL(page.url()).searchParams.has('page'), false, 'Changing size should reset pagination');
    await choose(100);
    await choose(16);
    await page.goto(base + '/katalog?items_per_page=10000', {waitUntil: 'domcontentloaded'});
    assert.equal(await page.locator(selector).inputValue(), '16');
    assert.equal(await page.locator('.view-content .tv-product-card').count(), 16, 'Unsupported sizes must not bypass the limit');
    await page.setViewportSize({width: 390, height: 844});
    assert.equal(await page.locator(selector).isVisible(), true);
    assert.ok(await page.locator(selector).evaluate(element => element.getBoundingClientRect().right <= innerWidth), 'Page-size control overflows mobile viewport');
    await page.goto(new URL(category, base).href, {waitUntil: 'domcontentloaded'});
    await page.waitForSelector('.tv-catalog--ajax ' + selector);
    assert.equal(await page.locator(selector).inputValue(), '16');
    const categoryPath = new URL(await page.locator('form.views-exposed-form').getAttribute('action'), base).pathname;
    await page.locator(selector).selectOption('32');
    await page.waitForFunction(() => new URL(location.href).searchParams.get('items_per_page') === '32' && !document.querySelector('.tv-faceted-catalog').classList.contains('is-loading'));
    const categoryCount = await page.locator('.view-content .tv-product-card').count();
    assert.equal(new URL(page.url()).pathname, categoryPath, 'Changing size should preserve the category route');
    assert.ok(categoryCount > 0 && categoryCount <= 32, 'Category page size was not applied');
    await page.goto(base + '/katalog?search=filtr&items_per_page=16', {waitUntil: 'domcontentloaded'});
    await page.waitForSelector('.tv-catalog--ajax ' + selector);
    await page.locator(selector).selectOption('32');
    await page.waitForFunction(() => new URL(location.href).searchParams.get('items_per_page') === '32' && !document.querySelector('.tv-faceted-catalog').classList.contains('is-loading'));
    assert.equal(new URL(page.url()).searchParams.get('search'), 'filtr', 'Changing size should preserve search');
    console.log('PASS: 16/32/64/100 items, AJAX, pagination persistence/reset, bounded values, mobile control, categories and search preservation.');
  }
  finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exit(1); });
