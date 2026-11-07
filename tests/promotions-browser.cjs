/* Local browser fixtures only: no orders or notifications are submitted. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('playwright');
const root = path.join(__dirname,'..');
const base = process.env.PROMOTION_TEST_URL || 'http://127.0.0.1:8765';
assert(['127.0.0.1','localhost'].includes(new URL(base).hostname));
const data = JSON.parse(execFileSync(path.join(root,'tests/runtime/php/php.exe'), ['-n','-d','extension_dir='+path.join(root,'tests/runtime/php/ext'),'-d','extension=mbstring',path.join(__dirname,'promotions.php'),'--fixtures'],{encoding:'utf8'}));
const catalog = JSON.parse(fs.readFileSync(path.join(root,'laravel/database/seeders/catalogue.json'),'utf8'));
Object.assign(catalog,{discounts:data.offers,promotionCountries:data.countries,serverTime:'2026-11-10T12:00:00Z'});
catalog.discounts.push({code:'AUTO10',type:'percent',value:10,active:true,rules:{automatic:true,countries:['CD'],minBv:100,startsOn:'2026-11-01',endsOn:'2026-11-10'}});
catalog.discounts.push({code:'MANUAL90',type:'percent',value:90,active:true,rules:{automatic:false,countries:['CD'],minBv:100}});
let checks=0;
async function run(){
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try {
  for(const width of [390,1280]){
   const page=await browser.newPage({viewport:{width,height:1000},reducedMotion:'reduce'});
   const errors=[];page.on('pageerror',error=>errors.push(error.message));
   await page.clock.install({time:new Date(catalog.serverTime)});
   await page.route('**/api/catalog',route=>route.fulfill({json:catalog}));
   await page.route('**/api/testimonials',route=>route.fulfill({json:{testimonials:[]}}));
   await page.route('**/api/account',route=>route.fulfill({status:401,json:{error:'Not signed in'}}));
   await page.addInitScript(()=>{if(!sessionStorage.getItem('promotion_browser_seeded')){localStorage.setItem('bzzworld_cart_v1',JSON.stringify([{id:'angel-moon',quantity:4}]));localStorage.setItem('bzzworld_market_v1','rdc');localStorage.setItem('edigit_applied_discount_v1','MANUAL90');sessionStorage.setItem('promotion_browser_seeded','1');}});
   await page.goto(base+'/shop-cart.php');
   await page.locator('#promotion-country option[value="CD"]').waitFor({state:'attached'});
   assert.equal(await page.locator('[name="distributorId"]').count(),0);checks++;
   assert.equal(await page.locator('#bzz-discount-code,[data-apply-discount],[data-clear-discount]').count(),0);checks++;
   assert.equal(await page.evaluate(()=>localStorage.getItem('edigit_applied_discount_v1')),null);checks++;
   await page.getByText('Cadeau offert : 1 carton d’AlphaMeta',{exact:true}).waitFor();checks++;
   for(const [quantity,label] of [[3,null],[4,'1 carton d’AlphaMeta'],[8,'2 cartons d’AlphaMeta'],[10,'2 cartons d’AlphaMeta'],[12,'3 cartons d’AlphaMeta']]) {
    await page.locator('[data-cart-input]').fill(String(quantity));
    await page.locator('[data-cart-input]').press('Tab');
    if(label) await page.getByText('Cadeau offert : '+label,{exact:true}).waitFor();
    else await page.locator('[data-promotion-summary] strong').waitFor({state:'detached'});
    checks++;
   }
   await page.locator('[data-market-select]').first().selectOption('afrique',{force:true});
   await page.locator('#promotion-country').selectOption('UG');
   await page.getByText('Cadeau offert : 3 boîtes d’AlphaVmax',{exact:true}).waitFor();checks++;
   await page.locator('#promotion-country').selectOption('CM');
   await page.getByText('Cadeau offert : 3 sets de Café ZenBru',{exact:true}).waitFor();checks++;
   await page.locator('[data-market-select]').first().selectOption('rdc',{force:true});
   await page.goto(base+'/checkout.php');
   await page.getByText('Cadeau offert : 3 cartons d’AlphaMeta',{exact:true}).waitFor();checks++;
   assert.equal(await page.locator('[name="distributorId"]').count(),0);checks++;
   assert.equal(await page.locator('#bzz-discount-code,[data-apply-discount],[data-clear-discount]').count(),0);checks++;
   assert(!(await page.locator('[data-promotion-summary]').textContent()).includes('AUTO10'));checks++;
   assert((await page.locator('[data-pricing-total]').textContent()).includes('702'));checks++;
   await page.locator('#checkout-firstName').fill('Test conservé');
   await page.locator('#checkout-legal').check();
   assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));checks++;
   await page.clock.fastForward(11*60*60*1000+1000);
   await page.getByText('Cadeau offert : 3 cartons d’AlphaMeta',{exact:true}).waitFor({state:'detached'});checks++;
   assert.equal(await page.locator('#bzz-discount-code').count(),0);checks++;
   assert((await page.locator('[data-pricing-total]').textContent()).includes('780'));checks++;
   assert.equal(await page.locator('#checkout-firstName').inputValue(),'Test conservé');checks++;
   assert(await page.locator('#checkout-legal').isChecked());checks++;
   assert.deepEqual(errors,[]);checks++;
   await page.screenshot({path:path.join(root,'tests/results/promotion-checkout-'+width+'.png'),fullPage:true});
   await page.close();
  }
 } finally {await browser.close();}
 console.log(`${checks} browser checks passed: automatic gift, open-cart expiry, preserved fields and responsive layout.`);
}
fs.mkdirSync(path.join(root,'tests/results'),{recursive:true});
run().catch(error=>{console.error(error);process.exitCode=1;});
