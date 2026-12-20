const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
const fixture = JSON.parse(fs.readFileSync('.local/account-test-fixture' + (base.endsWith(':8081') ? '-12' : '') + '.json', 'utf8'));
const artifacts = process.env.TAVARIVA_TEST_ARTIFACTS || '.local';
(async () => {
 const browser = await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
 try {
  const page = await browser.newPage({viewport:{width:1440,height:1000}});
  page.setDefaultNavigationTimeout(90000);
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(base+'/user/login');
  await page.locator('input[name=name]').fill(fixture.username);
  await page.locator('input[name=pass]').fill(fixture.password);
  await page.locator('form#user-login-form input[type=submit]').click();
  const reject = page.getByRole('button',{name:'Odrzuć opcjonalne',exact:true});
  if(await reject.isVisible()) await reject.click();
  const root = '/user/'+fixture.user_id;
  for(const [suffix, title] of [['','Moje konto'],['/orders','Moje zamówienia'],['/address-book','Moje adresy'],['/payment-methods','Metody płatności'],['/edit','Dane i ustawienia']]) {
   const response = await page.goto(base+root+suffix);
   assert.equal(response.status(),200,suffix);
   assert.match(response.headers()['cache-control'],/private/);
   assert.match(response.headers()['cache-control'],/no-store/);
   assert.match(response.headers()['x-robots-tag'],/noindex/);
   assert.equal(await page.locator('main h1').innerText(),title);
   assert.equal(await page.locator('.tv-account-nav a').count(),5);
   assert.equal(await page.locator('.tv-account-nav [aria-current=page]').innerText(),title);
   assert.doesNotMatch(await page.locator('main').innerText(),new RegExp(fixture.other_email));
   if(suffix==='') {
    assert.ok((await page.locator('.tv-account-recent').innerText()).includes(fixture.order_number));
    await page.screenshot({path:path.join(artifacts,'account-dashboard.png'),fullPage:true});
   }
   if(suffix==='/orders') {
    assert.ok((await page.locator('.tv-account-order-history').innerText()).includes(fixture.order_number));
    assert.ok(!(await page.locator('main').innerText()).includes(fixture.other_order_number));
    assert.ok(await page.locator('.tv-account-orders').isVisible());
   }
   if(suffix==='/edit') {
    assert.ok(await page.getByRole('button',{name:'Zapisz zmiany',exact:true}).isVisible());
    assert.equal(await page.locator('input[name=mail]').inputValue(),fixture.email);
    // Saving unchanged credentials must work without changing a password.
    await page.getByRole('button',{name:'Zapisz zmiany',exact:true}).click();
    assert.equal(await page.locator('input[name=mail]').inputValue(),fixture.email);
    assert.equal(await page.locator('.form-item--error-message').count(),0);
   }
   await page.setViewportSize({width:390,height:844});
   await page.goto(base+root+suffix);
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No mobile overflow '+suffix);
   if(suffix==='/orders' || suffix==='/edit') await page.screenshot({path:path.join(artifacts,'account'+suffix.replace('/','-')+'-mobile.png'),fullPage:true});
   await page.setViewportSize({width:1440,height:1000});
  }
  await page.goto(base+root+'/orders/'+fixture.order_id);
  assert.ok((await page.locator('main').innerText()).includes(fixture.order_number));
  assert.ok((await page.locator('main').innerText()).includes('Kupione produkty'));
  assert.equal(await page.locator('.tv-account-nav [aria-current=page]').innerText(),'Moje zamówienia');
  await page.goto(base+root+'/address-book');
  await page.getByRole('link',{name:'Dodaj nowy adres',exact:true}).click();
  assert.ok(await page.getByRole('button',{name:'Zapisz adres',exact:true}).isVisible());
  const country=page.locator('select[name="address[0][address][country_code]"]');
  if(await country.count() && await country.inputValue()!=='PL') await country.selectOption('PL');
  await page.locator('[name="address[0][address][given_name]"]').fill('Jan');
  await page.locator('[name="address[0][address][family_name]"]').fill('Testowy');
  await page.locator('[name="address[0][address][address_line1]"]').fill('Testowa 1');
  await page.locator('[name="address[0][address][postal_code]"]').fill('00-001');
  await page.locator('[name="address[0][address][locality]"]').fill('Warszawa');
  await page.getByRole('button',{name:'Zapisz adres',exact:true}).click();
  assert.ok((await page.locator('main').innerText()).includes('Testowa 1'));
  await page.getByRole('link',{name:'Edytuj adres',exact:true}).first().click();
  await page.locator('[name="address[0][address][address_line1]"]').fill('Testowa 2');
  await page.getByRole('button',{name:'Zapisz adres',exact:true}).click();
  assert.ok((await page.locator('main').innerText()).includes('Testowa 2'));
  // Core must continue rejecting foreign orders, even under the current user's URL.
  for(const url of [root+'/orders/'+fixture.other_order_id,'/user/'+fixture.other_user_id+'/orders/'+fixture.other_order_id,'/user/'+fixture.other_user_id+'/edit','/user/'+fixture.other_user_id+'/address-book','/user/'+fixture.other_user_id+'/payment-methods']) {
   const response=await page.goto(base+url);
   assert.equal(response.status(),403,'Foreign data denied: '+url);
   assert.ok(!(await page.locator('body').innerText()).includes(fixture.other_email));
  }
  const anonymous=await browser.newPage();
  const denied=await anonymous.goto(base+root+'/orders/'+fixture.order_id);
  assert.ok(denied.status()===403 || new URL(anonymous.url()).pathname.includes('/user/login'));
  await page.goto(base+root);
  await page.locator('.tv-account-nav__logout').click();
  assert.ok(new URL(page.url()).pathname.endsWith('/user/logout/confirm'),'Logout remains a native confirmation');
  assert.deepEqual(errors,[]);
  console.log('PASS all account tabs, order details, address create/edit, unchanged settings save, mobile, private cache and foreign/anonymous access: '+base);
 } finally {await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
