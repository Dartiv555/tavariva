const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
(async () => {
  const browser = await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
  try {
    const page = await browser.newPage({viewport:{width:1440,height:1100}});
    page.setDefaultNavigationTimeout(120000);
    const errors=[];
    page.on('pageerror', e=>errors.push(e.message));
    await page.goto(base+'/product/2');
    const decline = page.getByRole('button',{name:'Odrzuć opcjonalne',exact:true});
    if (await decline.isVisible()) await decline.click();
    await page.locator('.tv-product__buy input[type=submit]').click();
    await page.goto(base+'/cart');
    await page.locator('input[data-drupal-selector="edit-checkout"]').click();
    const output=path.resolve(__dirname,'../.local/checkout-ui',base.endsWith('8081')?'drupal12':'drupal11');
    fs.mkdirSync(output,{recursive:true});
    const guest=page.locator('input[data-drupal-selector="edit-login-guest-continue"]');
    if (await guest.count()) {
      assert.equal(await page.locator('h1').count(),1);
      await page.screenshot({path:path.join(output,'login-desktop.png'),fullPage:true});
      await guest.click();
    }
    assert.match(new URL(page.url()).pathname,/order_information$/);
    assert.equal(await page.locator('h1').innerText(),'Dane do zamówienia');
    assert.equal(await page.locator('.tv-checkout__progress li').count(),3);
    assert.equal(await page.locator('[aria-current=step]').count(),1);
    assert.equal(await page.locator('[name="contact_information[email_confirm]"]').count(),0,'Single email field');
    assert.equal(await page.locator('.tv-search').count(),0,'Focused checkout header');
    assert.equal(await page.locator('.tv-checkout-summary__items > li').count(),1);
    assert.equal(await page.locator('.tv-checkout-summary__image img').count(),1);
    assert.equal(await page.locator('.tv-checkout-summary__name').count(),1,'One product title');
    assert.ok(await page.locator('.tv-checkout__test-notice').isVisible(),'Test payment is clearly labelled');
    await page.locator('[name="contact_information[email]"]').fill('test-drupal12@tavariva.local');
    const coupon=page.locator('.checkout-pane-coupon-redemption');
    await coupon.locator('summary').click();
    await coupon.locator('input[name$="[code]"]').fill('TAVARIVA-INVALID-COUPON');
    await coupon.getByRole('button',{name:'Zastosuj kod'}).click();
    await page.getByText('Ten kod rabatowy jest nieprawidłowy.',{exact:false}).first().waitFor();
    assert.equal(await page.locator('[name="contact_information[email]"]').inputValue(),'test-drupal12@tavariva.local','Coupon AJAX preserves entered data');
    await coupon.locator('input[name$="[code]"]').fill('');
    const payment='payment_information[add_payment_method]';
    await page.locator(`[name="${payment}[payment_details][number]"]`).fill('4111111111111111');
    await page.locator(`[name="${payment}[payment_details][expiration][month]"]`).selectOption('12');
    await page.locator(`[name="${payment}[payment_details][expiration][year]"]`).selectOption('2028');
    await page.locator(`[name="${payment}[payment_details][security_code]"]`).fill('123');
    for (const [field,value] of Object.entries({given_name:'Test',family_name:'Checkout',address_line1:'Testowa 1',postal_code:'ABC',locality:'Warszawa'})) {
      await page.locator(`[name="${payment}[billing_information][address][0][address][${field}]"]`).fill(value);
    }
    await page.screenshot({path:path.join(output,'data-desktop.png'),fullPage:true});
    await page.setViewportSize({width:390,height:844});
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No mobile overflow');
    for (const input of await page.locator('.tv-checkout-form input:visible:not([type=hidden])').all()) {
      const box=await input.boundingBox(); assert.ok(box.x>=0&&box.x+box.width<=391,'Mobile input fits');
    }
    await page.screenshot({path:path.join(output,'data-mobile.png'),fullPage:true});
    await page.locator('input[name=op]').click();
    await page.waitForLoadState();
    assert.match(new URL(page.url()).pathname,/order_information$/,'Invalid address prevents review');
    assert.ok(await page.locator('.form-item--error-message').count()>0,'Errors next to invalid fields');
    assert.equal(await page.locator('[name="contact_information[email]"]').inputValue(),'test-drupal12@tavariva.local');
    const postal=page.locator(`[name="${payment}[billing_information][address][0][address][postal_code]"]`);
    await postal.fill('00123');
    const cvv=page.locator(`[name="${payment}[payment_details][security_code]"]`);
    if (await cvv.count()) await cvv.fill('123');
    await page.locator('input[name=op]').click();
    await page.waitForURL(/\/review(?:\?|$)/);
    assert.match(await page.locator('.tv-checkout__main').innerText(),/00-123/,'Server normalizes Polish postal code');
    assert.match(await page.locator('[aria-current=step]').innerText(),/Podsumowanie/);
    const next=page.locator('input[name=op]');
    assert.equal(await next.inputValue(),'Zamawiam i płacę');
    const terms=page.locator('[name="tv_terms[accept]"]');
    assert.ok(!(await terms.isChecked()),'Terms are never preselected');
    await page.screenshot({path:path.join(output,'review-mobile.png'),fullPage:true});
    await page.setViewportSize({width:1440,height:1100});
    await page.screenshot({path:path.join(output,'review-desktop.png'),fullPage:true});
    // Missing terms must leave the order unplaced and allow correction.
    await next.click();
    await page.waitForLoadState();
    assert.match(new URL(page.url()).pathname,/review$/,'Cannot order without terms');
    assert.ok((await page.locator('.form-item--error-message').count()>0) || await page.locator('[name="tv_terms[accept]"]').evaluate(el=>!el.checkValidity()),'Terms rejection is reported inline or by native validation');
    await page.getByRole('link',{name:'Popraw dane',exact:true}).click();
    await page.waitForURL(/\/order_information(?:\?|$)/);
    assert.equal(await page.locator('[name="contact_information[email]"]').inputValue(),'test-drupal12@tavariva.local','Back navigation preserves data');
    await page.locator('input[name=op]').click();
    await page.waitForURL(/\/review(?:\?|$)/);
    if (base==='http://127.0.0.1:8081') {
      const response=await page.request.get(page.url());
      assert.equal(response.headers()['x-tavariva-environment'],'drupal12-preview');
      await page.locator('[name="tv_terms[accept]"]').check();
      await page.locator('input[name=op]').click();
      await page.waitForURL(/\/complete(?:\?|$)/);
      assert.match(await page.locator('.tv-checkout-complete').innerText(),/Zamówienie zostało przyjęte/);
      assert.match(await page.locator('.tv-checkout-complete').innerText(),/Opłacone/);
      await page.screenshot({path:path.join(output,'complete-desktop.png'),fullPage:true});
    }
    assert.deepEqual(errors,[],'No JS errors');
    console.log('PASS checkout layout, guest flow, coupon AJAX, mobile fields, inline errors, postal normalization, data preservation, terms and completion.');
  } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
