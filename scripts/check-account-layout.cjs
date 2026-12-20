const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
(async () => {
 const browser=await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
 try {
  const page=await browser.newPage({viewport:{width:390,height:844}});
  page.setDefaultNavigationTimeout(90000);
  const login=JSON.parse(fs.readFileSync('.local/admin.json','utf8'));
  await page.goto(base+'/user/login');
  await page.locator('input[name=name]').fill(login.username);
  await page.locator('input[name=pass]').fill(login.password);
  await page.locator('form#user-login-form input[type=submit]').click();
  for(const suffix of ['', '/edit','/orders','/address-book','/payment-methods']) {
   assert.equal((await page.goto(base+'/user/1'+suffix)).status(),200);
   assert.equal(await page.locator('.tv-account-nav a').count(),5);
   for(const link of await page.locator('.tv-account-nav a').all()) {
    const box=await link.boundingBox();
    assert.ok(box.x>=0 && box.x+box.width<=390,'Every tab fits without horizontal scrolling: '+await link.innerText()+' '+JSON.stringify(box)+' nav='+await page.locator('.tv-account-nav').evaluate(el=>getComputedStyle(el).display));
   }
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
   if(suffix) assert.ok(await page.locator('.tv-account-panel').isVisible());
   if(suffix==='/edit') await page.screenshot({path:path.join(process.env.TAVARIVA_TEST_ARTIFACTS||'.local','account-settings-final-mobile.png'),fullPage:true});
  }
  console.log('PASS all tabs visible on mobile, content panels and own admin account theme: '+base);
 } finally {await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
