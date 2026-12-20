const{chromium}=require('../.local/browser/node_modules/playwright-core');const assert=require('node:assert/strict');const fs=require('node:fs');
(async()=>{const browser=await chromium.launch({executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});try{
 const base='http://127.0.0.1:8080',url=base+'/admin/commerce/categories/update';
 const anonymous=await browser.newContext();assert.equal((await anonymous.request.get(url,{timeout:90000})).status(),403,'Anonymous access denied');await anonymous.close();
 const p=await browser.newPage({viewport:{width:1440,height:1000}});p.setDefaultNavigationTimeout(90000);p.setDefaultTimeout(45000);const errors=[];p.on('pageerror',e=>errors.push(e.message));
 const c=JSON.parse(fs.readFileSync('.local/admin.json'));await p.goto(base+'/user/login');await p.locator('[name=name]').fill(c.username);await p.locator('[name=pass]').fill(c.password);await p.locator('#user-login-form [type=submit]').click();
 await p.goto(base+'/admin/structure/taxonomy/manage/tv_categories/overview');assert.ok(await p.getByRole('link',{name:'Aktualizuj dane kategorii',exact:true}).isVisible(),'Link on native category overview');
 await p.goto(url);const reject=p.getByRole('button',{name:'Odrzuć opcjonalne',exact:true});if(await reject.isVisible())await reject.click();
 assert.ok(await p.locator('[name="options[fill_descriptions]"]').isChecked());assert.ok(!await p.locator('[name="options[sync_names]"]').isChecked());
 await p.getByRole('button',{name:'Pokaż plan aktualizacji',exact:true}).click();await p.getByText('Plan aktualizacji',{exact:true}).waitFor();
 const apply=p.getByRole('button',{name:'Zaktualizuj dane kategorii',exact:true});
 if(await apply.isEnabled()) {
   // A changed scope must invalidate the preview instead of silently applying it.
   await p.locator('[name="options[sync_names]"]').check();await apply.click();await p.getByText('Dane lub opcje zmieniły się od podglądu.',{exact:false}).first().waitFor();
   await p.locator('[name="options[sync_names]"]').uncheck();await p.getByRole('button',{name:'Pokaż plan aktualizacji',exact:true}).click();
   await p.screenshot({path:'.local/category-update-preview.png',fullPage:true});
   await p.getByRole('button',{name:'Zaktualizuj dane kategorii',exact:true}).click();
   await p.waitForURL(u=>u.pathname.endsWith('/admin/commerce/categories/update')&&!u.searchParams.has('op'),{timeout:180000});
   await p.getByText(/Zaktualizowano dane \d+ kategorii i odświeżono wyszukiwanie/).waitFor({timeout:180000});
 }
 await p.goto(url);await p.getByRole('button',{name:'Pokaż plan aktualizacji',exact:true}).click();
 assert.ok(await p.getByRole('button',{name:'Zaktualizuj dane kategorii',exact:true}).isDisabled(),'No-op update cannot run again');
 assert.ok((await p.locator('main').innerText()).includes('Kategorie są aktualne.'));
 await p.screenshot({path:'.local/category-update-complete.png',fullPage:true});assert.deepEqual(errors,[]);
 console.log('PASS category updater permission, native overview link, preview, scope-change protection, Batch update and idempotent no-op.');
}finally{await browser.close()}})().catch(e=>{console.error(e);process.exit(1)});
