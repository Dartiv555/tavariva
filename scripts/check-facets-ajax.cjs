const {chromium}=require('../.local/browser/node_modules/playwright-core');
const assert=require('node:assert/strict');const fs=require('node:fs');
const base='http://127.0.0.1:8080',fixture=JSON.parse(fs.readFileSync('.local/facets-test-fixture.json','utf8'));
(async()=>{const browser=await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});try{
 const page=await browser.newPage({viewport:{width:1440,height:1000}});page.setDefaultTimeout(45000);page.setDefaultNavigationTimeout(90000);
 const errors=[];const requests=[];page.on('pageerror',e=>errors.push(e.message));page.on('request',r=>{if(r.resourceType()==='fetch')requests.push(r.url());});
 async function results(count){await page.waitForFunction(n=>document.querySelector('.tv-faceted-catalog')?.getAttribute('aria-busy')==='false'&&document.querySelectorAll('.tv-product-card').length===n&&!document.querySelector('.tv-catalog-status.is-error')&&document.querySelector('[data-tv-catalog-status]')?.textContent.includes('Zaktualizowano'),count);assert.equal(await page.evaluate(()=>window.tvCatalogDocument), 'same-document','Catalog navigated instead of AJAX');}
 async function open(){const box=page.locator('.tv-facet-sidebar');if(await box.getAttribute('open')===null)await box.locator('> summary').click();}
 await page.goto(base+'/katalog');await page.locator('.tv-catalog--ajax').waitFor();await page.evaluate(()=>window.tvCatalogDocument='same-document');
 const reject=page.getByRole('button',{name:'Odrzuć opcjonalne',exact:true});if(await reject.isVisible())await reject.click();
 assert.equal(await page.locator('.tv-product-card').count(),4);assert.equal(await page.locator('.tv-facet-sidebar').getAttribute('open'),null);
 assert.ok(await page.locator('.tv-faceted-toolbar .tv-facet-sidebar').count()===1,'Filter dropdown is not in the top toolbar');
 assert.equal(await page.locator('.tv-faceted-toolbar [name=search]').isVisible(),false,'Search should be inside the closed dropdown');assert.equal(await page.locator('.tv-faceted-toolbar [name=category]').isVisible(),false,'Category should be inside the closed dropdown');
 const toolbar=await page.locator('.tv-faceted-toolbar').boundingBox(),grid=await page.locator('.tv-faceted-catalog > .view-content').boundingBox(),summary=await page.locator('.tv-facet-sidebar > summary').boundingBox();await page.screenshot({path:'.local/facets-ajax-layout-debug.png',fullPage:true});assert.ok(Math.abs(toolbar.x-grid.x)<2,'Results still have a sidebar offset');assert.ok(Math.abs(summary.x+summary.width-grid.x-grid.width)<2,'Filter button is not aligned right');
 await open();await page.getByRole('checkbox',{name:/^Srebrny \(/}).check();await results(2);
 assert.ok(await page.locator('.tv-facet-sidebar').getAttribute('open')!==null,'Panel closed while choosing values');
 assert.equal(await page.locator('.tv-facet-count').innerText(),'1');assert.equal(await page.getByRole('checkbox',{name:/^Dostępny \(/}).count(),0,'Facet values did not refresh for the selected variant');
 const power=page.locator('[data-tv-facet-key="'+fixture.moc_key+'"]');if(await power.getAttribute('open')===null)await power.locator('> summary').click();
 await power.getByRole('checkbox',{name:'200 W (1)',exact:true}).check();await results(1);
 assert.ok((await page.locator('.tv-product-card__price').innerText()).includes('299'));assert.match(await page.locator('.tv-product-card h2 a').getAttribute('href'),new RegExp('[?&]v='+fixture.variant_b+'(?:&|$)'));
 assert.ok(await power.getByRole('checkbox',{name:'200 W (1)',exact:true}).evaluate(el=>el===document.activeElement),'Checkbox focus was lost');
 assert.equal(await page.locator('.tv-facet-count').innerText(),'2');
 await page.screenshot({path:'.local/facets-ajax-desktop-open.png',fullPage:true});
 await page.goBack();await results(2);await page.goForward();await results(1);
 await page.keyboard.press('Escape');assert.equal(await page.locator('.tv-facet-sidebar').getAttribute('open'),null);
 await open();
 await page.getByRole('button',{name:'Wyczyść',exact:true}).click();await results(4);assert.equal(await page.locator('.tv-facet-count').count(),0);
 await open();
 await page.locator('select[name=category]').selectOption({label:'AGD'});await results(1);assert.ok((await page.locator('.tv-product-card h2').innerText()).includes('Ekspres'));
 await page.getByRole('button',{name:'Wyczyść',exact:true}).click();await results(4);
 await open();
 const input=page.locator('.tv-faceted-toolbar [name=search]');await input.fill(fixture.sku_b);await results(1);assert.equal(await input.inputValue(),fixture.sku_b);assert.ok(await input.evaluate(el=>el===document.activeElement));
 // Failed requests retain the form/results, offer a normal link and allow retry.
 await page.route('**/*',route=>{const r=route.request();const u=new URL(r.url());return r.resourceType()==='fetch'&&u.searchParams.get('search')==='TV-ERROR-AJAX'?route.abort('failed'):route.continue();});
 await input.fill('TV-ERROR-AJAX');await page.locator('.tv-catalog-status.is-error').waitFor();assert.ok(await page.locator('[data-tv-catalog-error]').getByRole('link',{name:'Otwórz wyniki',exact:true}).isVisible());assert.equal(await page.locator('.tv-product-card').count(),1);
 await input.fill(fixture.sku_b);await results(1);assert.equal(await page.locator('.tv-catalog-status.is-error').count(),0);await page.unroute('**/*');
 // A newer change cancels an already dispatched request; only its results survive.
 const first=page.waitForRequest(r=>r.resourceType()==='fetch'&&new URL(r.url()).searchParams.get('search')==='TV-NO-MATCH');await input.fill('TV-NO-MATCH');await first;await input.fill(fixture.sku_b);await results(1);assert.equal(await input.inputValue(),fixture.sku_b);
 await page.reload();assert.equal(await page.locator('.tv-product-card').count(),1);assert.match(await page.locator('.tv-product-card h2 a').getAttribute('href'),new RegExp('[?&]v='+fixture.variant_b+'(?:&|$)'));
 await page.locator('.tv-product-card h2 a').click();assert.ok((await page.locator('.tv-product-facts').innerText()).includes('200 W'));
 const query=new URLSearchParams();query.append('attr_tv_variant[]','Srebrny');query.append('facet_stock[]','Dostępny');await page.goto(base+'/katalog?'+query);assert.equal(await page.locator('.tv-product-card').count(),0);assert.ok(await page.locator('.tv-catalog-empty').isVisible());
 await page.evaluate(()=>window.tvCatalogDocument='same-document');await open();await page.getByRole('button',{name:'Wyczyść',exact:true}).click();await results(4);
 await page.screenshot({path:'.local/facets-ajax-desktop.png',fullPage:true});await page.setViewportSize({width:390,height:844});await open();assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Mobile overflow');await page.screenshot({path:'.local/facets-ajax-mobile.png',fullPage:true});await page.getByRole('button',{name:'Gotowe',exact:true}).click();assert.equal(await page.locator('.tv-facet-sidebar').getAttribute('open'),null);
 const nojs=await browser.newContext({javaScriptEnabled:false});const staticPage=await nojs.newPage();staticPage.setDefaultNavigationTimeout(90000);await staticPage.goto(base+'/katalog');await staticPage.locator('.tv-facet-sidebar > summary').click();await staticPage.getByRole('checkbox',{name:/^Srebrny \(/}).check();await staticPage.getByRole('button',{name:'Zastosuj filtry',exact:true}).click();assert.equal(await staticPage.locator('.tv-product-card').count(),2,'No-JS filtering failed');
 assert.ok(requests.length>=10,'Expected AJAX requests were not sent');assert.deepEqual(errors,[]);
 console.log('PASS top dropdown/full-width grid, automatic AJAX values/counts/results, same-variant price/URL/specs, focus/open-state, search/category/reset, back/forward/reload, failed-request retry, cancellation, mobile and no-JS.');
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1);});



