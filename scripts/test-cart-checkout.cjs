const {chromium}=require('../.local/browser/node_modules/playwright-core');
const assert=require('node:assert/strict');
const fs=require('node:fs');
(async()=>{
const base=process.env.TAVARIVA_TEST_URL||'http://127.0.0.1:8080';
assert(process.env.TAVARIVA_TEST_PRODUCTS, 'Set TAVARIVA_TEST_PRODUCTS to two published in-stock product IDs.');
const ids=process.env.TAVARIVA_TEST_PRODUCTS.split(',');
const browser=await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
const created=[];
try {
 for(let i=0;i<ids.length;i++) {
  const context=await browser.newContext({viewport:{width:i?390:1440,height:1000}});
  const page=await context.newPage();
  await page.goto(base+'/product/'+ids[i],{waitUntil:'networkidle',timeout:60000});
  const add=page.locator('.tv-product__buy input[type=submit]').first();
  assert(await add.isVisible(),'Product add-to-cart missing');
  const title=await page.locator('h1').first().innerText();
  const consent=page.getByRole('button',{name:'Odrzuć opcjonalne',exact:true});if(await consent.count())await consent.click();
  await add.click(); await page.waitForLoadState('networkidle');
  await page.goto(base+'/cart',{waitUntil:'networkidle',timeout:60000});
  fs.writeFileSync('.local/cart-test-'+i+'.html',await page.content());
  assert.equal(await page.locator('.tv-cart-item').count(),1,'One compact cart row');
  assert((await page.locator('.tv-cart-item__title').innerText()).trim(),'Cart product has title');
  const quantity=page.locator('.tv-cart-form input[type=number]').first();
  assert.equal(await quantity.inputValue(),'1');
  const images=await page.locator('.tv-cart-form .tv-cart-item__image img').evaluateAll(imgs=>imgs.map(e=>({w:e.getBoundingClientRect().width,h:e.getBoundingClientRect().height,src:e.currentSrc})));
  assert(images.every(e=>e.w<=90&&e.h<=90),'Cart thumbnails compact');
  assert.equal(await page.locator('.tv-cart-recommendation input[data-autocomplete-path]').count(),0,'No raw variation autocomplete');
  assert.equal(await page.locator('.tv-cart-recommendation a.tv-product-card__title[href*="/product/'+ids[i]+'"]').count(),0,'Current item excluded');
  const cartId=await page.locator('.tv-cart-recommendations').getAttribute('data-cart-id').catch(()=>null);
  if(cartId)created.push(Number(cartId));
  const recommendations=await page.locator('.tv-cart-recommendation .tv-product-card').evaluateAll(es=>es.map(e=>({text:e.innerText,link:e.querySelector('a[href]')?.getAttribute('href')})));
  const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2);
  assert(!overflow,'Cart fits viewport');
  await quantity.fill('2');
  await page.getByRole('button',{name:'Przelicz koszyk',exact:true}).click();
  await page.waitForLoadState('networkidle');
  assert.equal(await page.locator('.tv-cart-form input[type=number]').first().inputValue(),'2');
  await page.screenshot({path:'.local/cart-fixed-'+i+'.png',fullPage:true});
  await page.getByRole('button',{name:'Przejdź do zamówienia',exact:true}).click();
  await page.waitForLoadState('networkidle');
  const checkoutId=Number(new URL(page.url()).pathname.match(/checkout\/(\d+)/)?.[1]);
  assert(checkoutId,'Native checkout order route');
  if(!created.includes(checkoutId))created.push(checkoutId);
  const guest=page.getByRole('button',{name:'Kontynuuj bez konta',exact:true});
  if(await guest.count()){await guest.click();await page.waitForLoadState('networkidle');}
  fs.writeFileSync('.local/checkout-test-'+i+'.html',await page.content());
  assert.equal(await page.locator('.tv-checkout-summary__items li').count(),1,'Checkout summary uses exact current cart');
  assert((await page.locator('.tv-checkout-summary__details').innerText()).includes('2'),'Updated quantity in checkout');
  assert((await page.locator('.tv-checkout-summary__name').innerText()).replace(/\s+/g,' ').includes(title.replace(/\s+/g,' ')),'Checkout contains current cart product');
  assert(!(await page.locator('body').innerText()).includes('unexpected error'),'No fatal checkout');
  assert(!(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2)),'Checkout fits viewport');
  await page.screenshot({path:'.local/checkout-fixed-'+i+'.png',fullPage:true});
  console.log(JSON.stringify({product:ids[i],title,checkoutId,viewport:i?390:1440,images,recommendations}));
  // Remove only this isolated browser's draft items, without placing an order.
  await page.goto(base+'/cart',{waitUntil:'networkidle',timeout:60000});
  const recommendedAdd=page.locator('.tv-cart-recommendation__add input[type=submit]').first();
  if(i===0 && await recommendedAdd.count()) {
    const recommendedTitle=await page.locator('.tv-cart-recommendation').first().locator('.tv-product-card h2, .tv-product-card h3').first().innerText();
    console.log(JSON.stringify({quickAddForm:await recommendedAdd.evaluate(e=>({action:e.form.action,id:e.form.id,quantity:e.form.querySelector('input[type=number]')?.value}))}));
    await recommendedAdd.click();await page.waitForLoadState('networkidle');
    fs.writeFileSync('.local/cart-recommendation-post.html',await page.content());
    console.log(JSON.stringify({postUrl:page.url(),postMessages:await page.locator('[role=alert], .messages, .form-item--error-message').allInnerTexts()}));
    await page.goto(base+'/cart',{waitUntil:'networkidle',timeout:60000});
    fs.writeFileSync('.local/cart-after-recommendation.html',await page.content());
    console.log(JSON.stringify({afterRecommendation:await page.locator('[role=alert], .messages').allInnerTexts()}));
    assert.equal(await page.locator('.tv-cart-item').count(),2,'Recommendation adds to the same current cart');
    assert((await page.locator('.tv-cart-item__title').allInnerTexts()).some(t=>t.replace(/\s+/g,' ').trim()===recommendedTitle.replace(/\s+/g,' ').trim()),'Selected recommendation appears in cart');
    assert.equal(await page.locator('.tv-cart-recommendations').getAttribute('data-cart-id'),String(checkoutId),'Recommendation keeps same cart ID');
    await page.getByRole('button',{name:'Przejdź do zamówienia',exact:true}).click();await page.waitForLoadState('networkidle');
    const guestAgain=page.getByRole('button',{name:'Kontynuuj bez konta',exact:true});
    if(await guestAgain.count()){await guestAgain.click();await page.waitForLoadState('networkidle');}
    assert.equal(await page.locator('.tv-checkout-summary__items li').count(),2,'Checkout includes the added recommendation');
    await page.goto(base+'/cart',{waitUntil:'networkidle',timeout:60000});
  }

  const buttons=page.getByRole('button',{name:'Usuń',exact:true});
  for(let n=0;n<6 && await buttons.count();n++){await buttons.first().click();await page.waitForLoadState('networkidle');}
  assert.equal(await page.locator('.tv-cart-item').count(),0,'Test cart emptied');
  await context.close();
 }
 const empty=await browser.newPage();await empty.goto(base+'/cart',{waitUntil:'networkidle',timeout:60000});
 assert.equal(await empty.locator('.tv-cart-recommendations').count(),0,'New visitor has no other session recommendations');
 console.log(JSON.stringify({success:true,createdDraftCarts:created}));
} finally {fs.writeFileSync('.local/cart-test-created.json',JSON.stringify(created));await browser.close();}
})().catch(e=>{console.error(e.stack);process.exit(1);});
