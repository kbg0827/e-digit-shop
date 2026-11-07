/* Browser regression: responsive layout, navigation and existing management actions.
   API fixtures stay inside this browser; no test data is written to the application. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const base = process.env.ADMIN_TEST_URL || 'http://127.0.0.1:8000';
assert(['127.0.0.1', 'localhost'].includes(new URL(base).hostname), 'Use a local test server.');
const legacy = process.env.ADMIN_TEST_VARIANT === 'legacy';
const output = path.join(__dirname, 'results', legacy ? 'admin-dashboard-legacy' : 'admin-dashboard');
fs.mkdirSync(output, { recursive: true });
const views = ['overview','orders','products','delivery','discounts','formations','consultations','testimonials','analytics'];
let checks = 0;
function check(condition, message) { assert(condition, message); checks++; }

async function run() {
    const catalog = process.env.ADMIN_TEST_CATALOG
        ? JSON.parse(fs.readFileSync(process.env.ADMIN_TEST_CATALOG, 'utf8'))
        : await fetch(base + '/api/catalog').then(r => r.json());
    check(catalog.products.length > 0, 'Local catalog must load');
    const browser = await chromium.launch({channel: process.env.ADMIN_BROWSER_CHANNEL || 'chrome', headless:true});
    const page = await browser.newPage({viewport:{width:1440,height:1050}, reducedMotion:'reduce'});
    const errors = [];
    if (legacy) {
        await page.route('**/admin.php', route => route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(__dirname,'../admin.php'),'utf8').replace(/^<\?php[^]*?\?>/,'')}));
        for (const file of ['edigit-admin.js','edigit-api.js']) {
            await page.route('**/js/'+file+'?*', route => route.fulfill({contentType:'application/javascript',body:fs.readFileSync(path.join(__dirname,'../js',file),'utf8')}));
        }
    }
    page.on('pageerror', e => errors.push(e.message));
    let analyticsFailure = false, requestFailure = false, maintenanceEnabled = false, maintenanceFailure = false, paymentFailure = false;
    const writes = [];
    const long = 'DescriptionTrèsLongueSansEspaces'.repeat(6);
    const statuses = {nouvelle:'Nouvelle',confirmee:'Confirmée',livree:'Livrée',annulee:'Annulée'};
    const orders = [
        {id:901, number:'TEST-901', status:'nouvelle', total:125.50, createdAt:'2026-10-05 12:00:00', customer:{firstName:'Client',lastName:'De vérification',phone:'+243000000000',email:'test@example.test',city:'Kinshasa'}, items:[{name:long,quantity:2}],allowedStatuses:['nouvelle','confirmee','annulee'],notes:long,history:[],paymentReceipt:null},
        {id:900, number:'TEST-900', status:'livree', total:65,createdAt:'2026-10-04 12:00:00',customer:{firstName:'Test'},items:[],allowedStatuses:['livree'],paymentReceipt:{number:'TEST-RECU',amount:65,currency:'USD'}},
        {id:899, number:'TEST-899', status:'annulee', total:9999,createdAt:'2026-10-03 12:00:00',customer:{firstName:'Test'},items:[],allowedStatuses:['annulee'],paymentReceipt:null},
        {id:898, number:'TEST-SANS-EMAIL', status:'confirmee', total:65,createdAt:'2026-10-13 12:00:00',customer:{firstName:'Sans email',email:''},items:[],allowedStatuses:['confirmee','annulee'],containsQuote:false,paymentReceipt:null,paymentEmailEnabled:false,carrier:'Transporteur conservé',trackingNumber:'SUIVI-TEST'}
    ];
    const products = catalog.products.map((p,i)=>({...p,quantity:i === 0 ? 2 : 20, lowStockThreshold:5}));
    const deliveryRates = JSON.parse(fs.readFileSync(path.join(__dirname,'../php-api/delivery-zones.json'),'utf8')).rates;
    const discounts=[{code:'TEST10',type:'percent',value:10,note:long,active:true}];
    const daily = Array.from({length:30},(_,i)=>({date:new Date(Date.UTC(2026,8,6+i)).toISOString().slice(0,10),views:[8,10,6,14,23,17,11,12,18,25][i%10]}));
    await page.route('**/api/admin/**', async route => {
        const request = route.request();
        const url = new URL(request.url()).pathname;
        if (!['GET','HEAD'].includes(request.method())) writes.push({url,method:request.method(),body:request.postDataJSON()});
        let data = {};
        if (url.endsWith('/session')) data = {authenticated:true,admin:{name:'Test'}};
        else if (url.endsWith('/maintenance')) {
            if (request.method()==='PUT') {
                if (maintenanceFailure) return route.fulfill({status:503,json:{message:'Enregistrement indisponible.'}});
                maintenanceEnabled = request.postDataJSON().enabled;
            }
            data = {enabled:maintenanceEnabled};
        }
        else if (/\/orders\/\d+\/status$/.test(url) && request.method()==='PUT') {
            const order = orders.find(o=>url.endsWith('/'+o.id+'/status'));
            const payload = request.postDataJSON();
            if (payload.confirmPayment) {
                if (paymentFailure) return route.fulfill({status:503,json:{message:'Validation momentanément indisponible.'}});
                order.paymentReceipt = {number:'RECU-'+order.number,amount:payload.paymentAmount,currency:'USD',emailStatus:order.customer.email ? 'pending' : 'missing_email'};
            }
            order.status = payload.status;
            data = {order};
        }
        else if (url.endsWith('/status')) data = {setupRequired:false};
        else if (url.includes('/delivery-rates/') && request.method()==='PUT') {
            const rate = deliveryRates.find(item=>url.endsWith('/'+item.id));
            Object.assign(rate,request.postDataJSON());data={deliveryRate:rate};
        }
        else if (url.endsWith('/discounts') && request.method()==='POST') {
            const discount=request.postDataJSON();discounts.push(discount);data={discount};
        }
        else if (url.includes('/discounts/') && request.method()==='PUT') {
            const discount=discounts.find(item=>url.endsWith('/'+item.code));Object.assign(discount,request.postDataJSON());data={discount};
        }
        else if (url.includes('/discounts/') && request.method()==='DELETE') {
            const index=discounts.findIndex(item=>url.endsWith('/'+item.code));discounts.splice(index,1);data={ok:true};
        }
        else if (url.endsWith('/catalog')) data = {...catalog, products, deliveryRates, discounts};
        else if (url.endsWith('/analytics')) {
            if (analyticsFailure) return route.fulfill({status:503,json:{message:'Statistiques momentanément indisponibles.'}});
            data = {total:daily.reduce((sum,d)=>sum+d.views,0),today:daily.at(-1).views,daily,pages:[{label:'Boutique',views:245},{label:'Accueil',views:187}]};
        }
        else if (url.endsWith('/orders')) {
            if (requestFailure) return route.fulfill({status:503,json:{message:'Commandes temporairement indisponibles.'}});
            data = {orders,statuses};
        }
        else if (url.endsWith('/formation-inscriptions')) data = {inscriptions:[{id:1,fullName:long,trainingType:'Formation Bzzworld',phone:'+243000000000',email:'test@example.test',message:long}]};
        else if (url.endsWith('/consultations')) data = {consultations:[{id:1,fullName:long,subject:'Demande de consultation',message:long}]};
        else if (url.endsWith('/testimonials')) data = {testimonials:[{id:1,name:'Test',message:long,rating:5,approved:false,hasPublicationConsent:true}]};
        return route.fulfill({json:data});
    });
    await page.goto(base+'/admin.php');
    await page.locator('#admin-total-products').filter({hasText:String(products.length)}).waitFor();
    await page.locator('#admin-order-count').filter({hasText:'4'}).waitFor();
    await page.locator('#admin-audience-chart svg').waitFor({state:'attached'});
    check((await page.locator('#admin-revenue').textContent()).includes('65,00'), 'Revenue must only include confirmed payment receipts');
    const structure = await page.locator('[data-admin-view]').evaluateAll(nodes=>nodes.map(n=>({view:n.dataset.adminView,parent:n.parentElement.className})));
    check(structure.length === views.length && structure.every(n=>n.parent==='bzz-admin-shell'), 'Each view must be an independent sibling');
    check(await page.locator('[data-admin-view]:visible').count()===1, 'Exactly one view is visible');
    check(await page.locator('[id]').evaluateAll(ns=>new Set(ns.map(n=>n.id)).size===ns.length), 'IDs must be unique');
    await page.screenshot({path:path.join(output,'desktop-test.png'),fullPage:true});

    async function inspectLayout(label) {
        const problems = await page.evaluate(() => {
            const problems = [];
            const width = document.documentElement.clientWidth;
            if (document.documentElement.scrollWidth > width + 1) problems.push('document overflow');
            const visible = el=>el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden';
            const containers = document.querySelectorAll('.admin-view:not([hidden]), .admin-metrics, .admin-overview-grid, .admin-featured-products, .admin-header, .bzz-admin-product, .bzz-admin-two, .bzz-admin-three, .bzz-admin-product-actions, .admin-navigation, .admin-panel-heading, .bzz-admin-list-head');
            for (const container of containers) {
                if (!visible(container)) continue;
                const children = [...container.children].filter(el=>visible(el)&&!el.classList.contains('admin-sr-only'));
                for (let i=0;i<children.length;i++) {
                    const a = children[i].getBoundingClientRect();
                    if (a.width && a.height && (a.left < -1 || a.right > width+1)) problems.push('outside viewport: '+children[i].className);
                    for (let j=i+1;j<children.length;j++) {
                        const b = children[j].getBoundingClientRect();
                        if (Math.min(a.right,b.right)-Math.max(a.left,b.left)>1 && Math.min(a.bottom,b.bottom)-Math.max(a.top,b.top)>1) problems.push('overlap: '+children[i].className+' / '+children[j].className);
                    }
                }
            }
            return [...new Set(problems)];
        });
        check(problems.length===0, label+': '+problems.join(', '));
    }
    for (const width of [1920,1440,1280,1024,900,768,760,600,430,390,360,320]) {
        await page.setViewportSize({width,height:950});
        for (const view of views) {
            await page.locator('#admin-navigation [data-admin-nav="'+view+'"]').click();
            check(await page.locator('[data-admin-view]:visible').count()===1, width+' '+view+' view isolation');
            await inspectLayout(width+' '+view);
        }
        await page.locator('#admin-navigation [data-admin-nav="products"]').click();
        await page.locator('#admin-products [data-edit]').first().click();
        check(await page.locator('#product-form').isVisible(), 'Editor opens at '+width);
        await inspectLayout(width+' product editor');
        await page.getByRole('button',{name:'Fermer l’éditeur'}).click();
        if (width===390) {
            await page.locator('#admin-navigation [data-admin-nav="overview"]').click();
            await page.screenshot({path:path.join(output,'mobile-test.png'),fullPage:true});
        }
    }
    await page.setViewportSize({width:1440,height:1050});
    await page.locator('#admin-navigation [data-admin-nav="delivery"]').click();
    check(await page.locator('#admin-delivery-rates article').count()===24,'All 24 delivery communes are configurable');
    await page.locator('#delivery-rate-id').selectOption('maluku');
    check(await page.locator('#delivery-rate-amount').inputValue()==='10','Far commune loads the 10 USD rate');
    await page.locator('#delivery-rate-amount').selectOption('5');
    await page.locator('#delivery-rate-active').uncheck();
    await page.locator('#delivery-rate-form [type="submit"]').click();
    await page.locator('#delivery-rate-feedback').filter({hasText:'enregistré'}).waitFor();
    check(writes.some(write=>write.url.endsWith('/delivery-rates/maluku')&&write.body.amount===5&&write.body.active===false),'Delivery edits preserve commune, tariff and availability');
    check(await page.locator('#delivery-rate-amount').inputValue()==='5','Saved delivery tariff is reloaded from catalog');
    check(await page.locator('#delivery-rate-active').isChecked()===false,'Saved delivery availability is reloaded from catalog');
    await page.locator('#admin-navigation [data-admin-nav="discounts"]').click();
    await page.locator('#discount-reset').click();
    await page.locator('#discount-code').fill('FLASH100TEST');
    await page.locator('#discount-type').selectOption('gift');
    await page.locator('#discount-min-bv').fill('100');
    await page.locator('#discount-countries').fill('CD');
    await page.locator('#discount-start').fill('2026-11-01');await page.locator('#discount-end').fill('2026-11-10');
    await page.locator('#discount-gift').fill('1 carton d’AlphaMeta');
    await page.locator('#discount-form [type="submit"]').click();
    await page.locator('[data-edit-code="FLASH100TEST"]').waitFor();
    check(writes.some(write=>write.url.endsWith('/discounts')&&write.method==='POST'&&write.body.type==='gift'&&write.body.rules.automatic&&write.body.rules.minBv===100&&write.body.rules.countries[0]==='CD'),'Administration creates an automatic country/BV/date gift promotion');
    await page.locator('[data-edit-code="FLASH100TEST"]').click();
    check(await page.locator('#discount-end').inputValue()==='2026-11-10','Promotion validity is editable');
    await page.locator('#discount-min-bv').fill('200');await page.locator('#discount-active').uncheck();
    await page.locator('#discount-form [type="submit"]').click();
    await page.waitForFunction(()=>document.querySelector('#discount-form-title').textContent==='Nouveau code');
    check(writes.some(write=>write.url.endsWith('/discounts/FLASH100TEST')&&write.method==='PUT'&&write.body.active===false&&write.body.rules.minBv===200),'Administration edits and deactivates promotions');
    page.once('dialog',dialog=>dialog.accept());await page.locator('[data-delete-code="FLASH100TEST"]').click();
    await page.locator('[data-delete-code="FLASH100TEST"]').waitFor({state:'detached'});
    check(writes.some(write=>write.url.endsWith('/discounts/FLASH100TEST')&&write.method==='DELETE'),'Administration deletes promotions');
    await page.locator('#admin-global-search').fill(products[0].name);
    await page.locator('#admin-global-search-form button').click();
    check(await page.locator('#admin-products article').count()>=1, 'Search returns actual catalog results');
    await page.locator('#admin-search').fill('introuvable-849302');
    check(await page.locator('#admin-products .bzz-admin-empty').count()===1, 'Empty search has an empty state');
    await page.locator('#admin-navigation [data-admin-nav="overview"]').click();
    await page.locator('[data-admin-stock]').click();
    check(await page.locator('#admin-products article').count()===1, 'Stock shortcut filters exactly the low-stock product');
    await page.locator('#admin-products [data-edit]').first().click();
    check(await page.locator('#product-name').inputValue()===products[0].name, 'Existing editor receives selected product');
    await page.locator('#product-form button[type=submit]').click();
    await page.waitForFunction(()=>document.querySelector('#product-form-title').textContent==='Nouveau produit');
    check(writes.some(w=>w.method==='PUT' && w.url.includes('/products/') && w.body.name===products[0].name), 'Product save keeps the existing API payload');
    await page.getByRole('button',{name:'Fermer l’éditeur'}).click();
    await page.locator('#admin-navigation [data-admin-nav="orders"]').click();
    if (legacy) {
        await page.locator('[data-order-status="901"]').selectOption('confirmee');
    } else {
        await page.locator('[data-order-update="901"] [name=status]').selectOption('confirmee');
        await page.locator('[data-order-update="901"] button[type=submit]').click();
    }
    await page.waitForTimeout(100);
    check(writes.some(w=>w.url.endsWith('/901/status')&&w.body.status==='confirmee'), 'Order tracking still calls the existing API');
    if (!legacy) {
        check(!writes.find(w=>w.url.endsWith('/901/status')).body.confirmPayment, 'Saving tracking never confirms a payment');
        const paymentForm = page.locator('[data-payment-confirm="898"]');
        check(await paymentForm.isVisible(), 'An order without email can be paid');
        check((await paymentForm.textContent()).includes('Sans email client'), 'Missing email has a clear explanation');
        check(await page.locator('[data-payment-confirm="899"]').count()===0, 'Cancelled orders cannot be paid');
        check((await page.locator('#admin-orders').textContent()).includes('Commande annulée :'), 'Cancelled orders explain the restriction');
        check(await page.locator('[data-payment-confirm="900"]').count()===0, 'An existing receipt cannot be confirmed again');
        const beforePayment = writes.length;
        await paymentForm.getByRole('button',{name:'Valider le paiement'}).click();
        check(writes.length===beforePayment, 'A missing payment reference prevents submission');
        await paymentForm.locator('[name=paymentReference]').fill('CAISSE-TEST-898');
        await paymentForm.locator('[name=paymentMethod]').selectOption('Espèces');
        page.once('dialog', dialog=>dialog.dismiss());
        await paymentForm.getByRole('button',{name:'Valider le paiement'}).click();
        check(writes.length===beforePayment, 'Dismissing the confirmation sends no payment write');
        paymentFailure = true;
        const paymentError = new Promise(resolve=>{
            page.once('dialog', async dialog=>{
                check(dialog.type()==='confirm', 'Payment requires explicit confirmation');
                await dialog.accept();
                page.once('dialog', async errorDialog=>{
                    check(errorDialog.message()==='Validation momentanément indisponible.', 'Payment failures show the server error');
                    await errorDialog.dismiss();
                    resolve();
                });
            });
        });
        await paymentForm.getByRole('button',{name:'Valider le paiement'}).click();
        await paymentError;
        check(await paymentForm.getByRole('button',{name:'Valider le paiement'}).isEnabled(), 'A failed payment can be retried');
        paymentFailure = false;
        page.once('dialog', dialog=>dialog.accept());
        await paymentForm.getByRole('button',{name:'Valider le paiement'}).click();
        await page.locator('#admin-orders').getByText('RECU-TEST-SANS-EMAIL',{exact:true}).waitFor();
        check((await page.locator('#admin-orders').textContent()).includes('Aucun email envoyé'), 'Recorded payments without email do not claim email delivery');
        check(await page.locator('[data-payment-confirm="898"]').count()===0, 'Successful validation removes the payment action');
        const paymentWrite = writes.filter(w=>w.url.endsWith('/898/status')).at(-1);
        assert.deepEqual(paymentWrite.body,{status:'confirmee',confirmPayment:true,paymentAmount:65,paymentMethod:'Espèces',paymentReference:'CAISSE-TEST-898'});
        checks++;
        check(await page.locator('[data-order-update="898"] [name=trackingNumber]').inputValue()==='SUIVI-TEST', 'Payment preserves delivery tracking');
        await page.screenshot({path:path.join(output,'payment-confirmed-test.png'),fullPage:true});
        const toggle = page.locator('#admin-maintenance-toggle');
        check(await toggle.getAttribute('aria-checked')==='false', 'Maintenance starts disabled');
        const before = writes.length;
        page.once('dialog', dialog=>dialog.dismiss());
        await toggle.click();
        check(writes.length===before, 'Cancelling maintenance sends no write');
        page.once('dialog', dialog=>dialog.accept());
        await toggle.click();
        await page.locator('#admin-maintenance-state').filter({hasText:'Maintenance active'}).waitFor();
        check(await toggle.getAttribute('aria-checked')==='true', 'Maintenance button reflects server confirmation');
        check(await page.locator('#admin-maintenance-notice').isVisible(), 'Active maintenance has a visible banner');
        await page.reload();
        await page.locator('#admin-maintenance-state').filter({hasText:'Maintenance active'}).waitFor();
        maintenanceFailure = true;
        page.once('dialog', dialog=>dialog.accept());
        await toggle.click();
        await page.locator('#admin-maintenance-notice').filter({hasText:'Enregistrement indisponible'}).waitFor();
        check(await toggle.getAttribute('aria-checked')==='true', 'Failed write retains server state');
        maintenanceFailure = false;
        page.once('dialog', dialog=>dialog.accept());
        await toggle.click();
        await page.locator('#admin-maintenance-state').filter({hasText:'Site en ligne'}).waitFor();
        check(writes.some(w=>w.url.endsWith('/maintenance')&&w.body.enabled===false&&w.body.expectedEnabled===true), 'Maintenance can be disabled with the expected current state');
        await page.locator('#admin-navigation [data-admin-nav="overview"]').click();
        await page.screenshot({path:path.join(output,'desktop-test.png'),fullPage:true});
    }
    await page.locator('#admin-navigation [data-admin-nav="analytics"]').click();
    analyticsFailure = true;
    await page.locator('#admin-analytics-refresh').click();
    await page.locator('#admin-analytics').filter({hasText:'indisponibles'}).waitFor();
    check(await page.locator('#admin-views-total').textContent()==='—', 'Failed analytics are not shown as zero');
    analyticsFailure = false;
    await page.locator('#admin-analytics-refresh').click();
    await page.locator('#admin-audience-chart svg').waitFor({state:'attached'});
    requestFailure = true;
    await page.reload();
    await page.locator('#admin-dashboard-error').waitFor();
    check(await page.locator('#admin-order-count').textContent()==='—', 'Failed orders are not shown as zero');
    check(errors.length===0, 'No browser errors: '+errors.join('; '));
    await page.locator('#admin-lock').click();
    await page.locator('#admin-login').waitFor();
    check(await page.locator('#admin-dashboard').isHidden(), 'Logout hides the dashboard');
    check(await page.locator('#admin-orders').textContent()==='', 'Logout clears private order data');
    await page.screenshot({path:path.join(output,'login.png'),fullPage:true});
    fs.writeFileSync(path.join(output,'results.json'),JSON.stringify({checks,viewports:[1920,1440,1280,1024,900,768,760,600,430,390,360,320],views,errors,fixtureData:true},null,2));
    await browser.close();
    console.log(checks+' admin dashboard checks passed across 12 viewport widths.');
}
run().catch(error=>{console.error(error);process.exit(1);});
