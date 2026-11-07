const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const root = path.join(__dirname, '..');
const php = path.join(root, 'tests/runtime/php/php.exe');
const data = JSON.parse(execFileSync(php, ['-n', '-d', 'extension_dir=' + path.join(root,'tests/runtime/php/ext'), '-d', 'extension=mbstring', path.join(__dirname,'promotions.php'), '--fixtures'], {encoding:'utf8'}));
assert.equal(fs.readFileSync(path.join(root,'php-api/promotions.php'),'utf8'),fs.readFileSync(path.join(root,'laravel/app/Support/promotion-functions.php'),'utf8'));
for (const file of ['js/bzzworld-store.js','laravel/public/js/bzzworld-store.js']) {
  const source = fs.readFileSync(path.join(root,file),'utf8');
  let fixture;
  const context = {promotionCountries:data.countries, Intl, Date:class extends Date {static now(){return Date.parse(fixture.time);}},
    promotionClockOffset:0, promotionContext:()=>fixture.context, loadDiscounts:()=>data.offers,
    readLocalValue:()=>'', normalizeCode:value=>value, appliedDiscountKey:'test', config:{},
    deliverySelection:{included:false,rateId:''}, activeMarketId:'rdc', deliveryRates:[]};
  const start = source.indexOf('    function promotionEligible(');
  vm.runInNewContext(source.slice(start,source.indexOf('    function activeDiscount(',start)),context);
  const pricingStart=source.indexOf('    function discountAmount(');
  vm.runInNewContext(source.slice(pricingStart,source.indexOf('    function promotionFieldsMarkup(',pricingStart)),context);
  for(fixture of data.fixtures) {
    const actual=context.discountSummary(260);
    assert.deepEqual(JSON.parse(JSON.stringify(actual.gifts)),fixture.result.gifts);
  }
}
const catalog = {window:{}};
vm.runInNewContext(fs.readFileSync(path.join(root,'js/bzzworld-products.js'),'utf8'), catalog);
const seed = JSON.parse(fs.readFileSync(path.join(root,'laravel/database/seeders/catalogue.json'),'utf8'));
for(const [id,price] of Object.entries({'alpha-blossom':57,alphavmax:57,minoseed:57,'angel-moon':59,alphameta:60,'alphaspin-straw':199,'ismart-s3-pillow':230,alphaspin:639,'ismart-s3':1480})) {
  assert.equal(catalog.window.BZZWORLD_PRODUCTS.find(p=>p.id===id).prices.usa,price);
  assert.equal(seed.products.find(p=>p.id===id).prices.usa,price);
}
console.log(`${data.fixtures.length * 2} browser/server quantity and country comparisons and 18 USA price checks passed.`);
