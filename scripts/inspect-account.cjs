const { chromium } = require('../.local/browser/node_modules/playwright-core');
const fs = require('node:fs');
const base = process.env.TAVARIVA_TEST_URL || 'http://127.0.0.1:8080';
(async () => {
 const browser = await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
 try {
  const page=await browser.newPage({viewport:{width:1440,height:1000}});
  const credentials=JSON.parse(fs.readFileSync('.local/admin.json','utf8'));
  await page.goto(base+'/user/login');
  await page.locator('input[name=name]').fill(credentials.username);
  await page.locator('input[name=pass]').fill(credentials.password);
  await page.locator('form#user-login-form input[type=submit]').click();
  for(const path of ['/user/1','/user/1/edit','/user/1/orders','/user/1/address-book','/user/1/payment-methods']) {
   const response=await page.goto(base+path);
   const links=await page.locator('main a').evaluateAll(nodes=>nodes.map(n=>({label:n.textContent.trim(),href:n.getAttribute('href')})));
   const forms=await page.locator('main form').evaluateAll(nodes=>nodes.map(n=>({id:n.id,fields:[...n.querySelectorAll('input,select')].map(i=>({name:i.name,type:i.type}))})));
   console.log(JSON.stringify({path,status:response.status(),content:await page.locator('main').innerText(),links,forms}));
   if(path==='/user/1') await page.screenshot({path:'.local/account-before.png',fullPage:true});
  }
 } finally {await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
