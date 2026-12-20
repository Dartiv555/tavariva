const {chromium}=require('../.local/browser/node_modules/playwright-core');
const fs=require('node:fs');
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
 try{
  const page=await browser.newPage();
  page.setDefaultNavigationTimeout(90000);
  const login=JSON.parse(fs.readFileSync('.local/admin.json','utf8'));
  await page.goto('http://127.0.0.1:8080/user/login');
  await page.locator('input[name=name]').fill(login.username);
  await page.locator('input[name=pass]').fill(login.password);
  await page.locator('form#user-login-form input[type=submit]').click();
  const response=await page.goto('http://127.0.0.1:8080/admin/commerce/config/tavariva-facets');
  assert.equal(response.status(),200);
  const parameters=await page.locator('textarea[name=parameters]').inputValue();
  await page.locator('input[data-drupal-selector=edit-submit]').click();
  assert.ok(!(await page.locator('.messages--error').count()),'Settings save without schema or validation errors');
  assert.equal(await page.locator('textarea[name=parameters]').inputValue(),parameters);
  console.log('PASS facet settings form saves and retains configured parameters.');
 }finally{await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
