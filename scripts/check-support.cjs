const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
(async () => {
  const browser = await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
  try {
    const context = await browser.newContext({viewport:{width:1440,height:1000}});
    const page = await context.newPage();
    page.setDefaultNavigationTimeout(120000);
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    let response = await page.goto(base + '/katalog');
    assert.equal(response.status(),200);
    assert.equal(await page.locator('.tv-footer__grid > *').count(),4);
    assert.match(await page.locator('footer').innerText(),/Vendoo Kamil Pikul/);
    assert.match(await page.locator('footer').innerText(),/7292615403/);
    await page.locator('.klaro .cookie-notice').waitFor();
    await page.getByRole('button',{name:'Odrzuć opcjonalne',exact:true}).click();
    assert.ok((await context.cookies()).find(c=>c.name==='klaro'));
    await page.locator('footer [data-tv-consent-settings]').click();
    await page.locator('.klaro .cookie-modal').waitFor();
    await page.getByRole('button',{name:/Zamknij|Close/}).first().click();
    for (const id of ['regulamin','polityka-prywatnosci','cookies','dostawa-i-platnosci','zwroty-i-reklamacje','pomoc']) {
      response = await page.goto(base + '/informacje/' + id);
      assert.equal(response.status(),200,id);
      assert.ok(await page.locator('.tv-information').isVisible());
      assert.match(await page.locator('.tv-draft-notice').innerText(),/Wersja robocza/);
    }
    for (const kind of ['contact','withdrawal']) {
      const route = kind==='contact'?'/kontakt':'/odstapienie-od-umowy';
      response = await page.goto(base+route);
      assert.equal(response.status(),200);
      assert.match(response.headers()['cache-control'],/no-store/);
      await page.locator('input[name=name]').fill('Test formularza');
      await page.locator('input[name=email]').fill('test-support@tavariva.local');
      if (kind==='contact') await page.locator('input[name=subject]').fill('Test kontaktu');
      else {
        await page.locator('input[name=order_number]').fill('TEST-SUPPORT');
        await page.locator('input[name=declaration]').check();
      }
      await page.locator('textarea[name=message]').fill('Test formularza: '+kind+' <script>window.supportXss=true</script>');
      await page.locator('form.tv-service-form input[type=submit]').click();
      await page.waitForLoadState();
      assert.match(await page.locator('main').innerText(),/Przyjęliśmy zgłoszenie/);
    }
    const denied=await page.goto(base+'/admin/commerce/customer-service');
    assert.ok([403,200].includes(denied.status()));
    assert.doesNotMatch(await page.locator('main').innerText(),/TEST-SUPPORT/);
    const credentials=JSON.parse(fs.readFileSync(path.resolve(__dirname,'../.local/admin.json'),'utf8').replace(/^\uFEFF/,''));
    await page.goto(base+'/user/login');
    await page.locator('[name=name]').fill(credentials.username);
    await page.locator('[name=pass]').fill(credentials.password);
    await Promise.all([page.waitForURL(u=>!u.pathname.endsWith('/login')),page.locator('input[type=submit]').click()]);
    response=await page.goto(base+'/admin/commerce/customer-service');
    assert.equal(response.status(),200);
    assert.match(await page.locator('main').innerText(),/Test kontaktu/);
    await page.locator('main table tbody tr a').first().click();
    assert.match(await page.locator('main').innerText(),/window.supportXss/);
    assert.equal(await page.evaluate(()=>window.supportXss),undefined);
    response=await page.goto(base+'/admin/commerce/config/tavariva/customer-service');
    assert.equal(response.status(),200);
    assert.equal(await page.locator('[name=nip]').inputValue(),'7292615403');
    await page.goto(base+'/katalog');
    await page.locator('footer').screenshot({path:path.resolve(__dirname,'../.local/footer-desktop.png')});
    await page.setViewportSize({width:390,height:844});
    await page.goto(base+'/kontakt');
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Mobile form and footer fit');
    assert.deepEqual(errors,[]);
    console.log('PASS footer, legal pages, cookie refusal/reopening, contact and withdrawal, private responses, staff-only access, escaped messages and mobile.');
  } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
