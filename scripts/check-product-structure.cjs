const { chromium } = require('../.local/browser/node_modules/playwright-core');
const assert = require('node:assert/strict');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
(async () => {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  try {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    for (const id of [1, 2, 3]) {
      assert.equal((await page.goto(base + '/product/' + id)).status(), 200);
      assert.equal(await page.locator('h1').count(), 1);
      assert.ok(await page.locator('.tv-product-facts tbody tr').count() >= 3);
      assert.equal(await page.locator('#tv-product-questions h3').count(), 2);
      assert.ok(await page.locator('#tv-product-questions').isVisible());
      const graph = JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())['@graph'];
      assert.ok(!graph.some(item => item['@type'] === 'FAQPage' || item.aggregateRating), 'No synthetic ratings or FAQ schema');
      for (const product of graph.filter(item => item['@type'] === 'Product')) {
        for (const fact of product.additionalProperty || []) {
          if (fact.name === 'Wariant') continue;
          const text = await page.locator('.tv-product-facts').innerText();
          assert.ok(text.includes(fact.name) && text.includes(fact.value), 'Visible facts agree with schema');
        }
      }
      if (id === 1) {
        const group = graph.find(item => item['@type'] === 'ProductGroup');
        const variants = graph.filter(item => item['@type'] === 'Product');
        assert.equal(group.hasVariant.length, 2);
        assert.ok(group.variesBy.includes('https://schema.org/color'));
        assert.equal(await page.locator('.tv-variant-table tbody tr').count(), 2);
        assert.deepEqual(variants.map(v => Number(v.offers.price)).sort(), [499, 529]);
        assert.ok(variants.some(v => v.offers.availability.endsWith('/OutOfStock')));
        for (const variant of variants) {
          const url = new URL(variant.url);
          await page.goto(base + '/product/1' + url.search);
          assert.ok((await page.locator('.tv-product__codes').innerText()).includes(variant.sku));
          const price = (await page.locator('.tv-product__price').innerText()).replace(/\s/g, '').replace(',', '.');
          assert.ok(price.includes(Number(variant.offers.price).toFixed(2)), 'Variant URL renders its own price without JavaScript');
        }
      }
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(base + '/product/1');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    await page.goto(base + '/katalog');
    assert.ok(await page.locator('.tv-product-card__facts').count() > 0);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    console.log('PASS SSR facts/questions, ProductGroup, individual variant prices/stock/URLs, honest schema and mobile layout: ' + base);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
