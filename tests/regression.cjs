const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.join(__dirname, '..');
const read = p => fs.readFileSync(path.join(root, p), 'utf8');
let checks = 0;
const check = (value, expected) => { assert.deepEqual(value, expected); checks++; };
async function run() {
  for (const [url, base, expected] of [
    ['https://example.test/index.php', 'https://example.test/', '/api/catalog'],
    ['https://example.test/produit/angel-moon', 'https://example.test/', '/api/catalog'],
    ['https://example.test/shop/produit/angel-moon', 'https://example.test/shop/', '/shop/api/catalog'],
    ['https://example.test/shop/boutique/', 'https://example.test/shop/', '/shop/api/catalog']
  ]) {
    let requested;
    const context = {window:{location:new URL(url),fetch:true}, document:{baseURI:base}, URL, FormData,
      fetch:async (target) => { requested=target; return {ok:true,text:async()=>'{"products":[]}'}; }};
    vm.runInNewContext(read('js/edigit-api.js'), context);
    await context.window.EDIGIT_API.catalog(); check(requested, expected);
  }
  const store = read('js/bzzworld-store.js');

  // The server-rendered E-House card must survive every catalog/pricing refresh.
  for (const [script,partial] of [
    ['js/bzzworld-store.js','includes/ehouse-project.php'],
    ['laravel/public/js/bzzworld-store.js','laravel/resources/views/partials/ehouse-project.blade.php']
  ]) {
    const markup = read(partial);
    check((markup.match(/data-edigit-project="e-house"/g) || []).length,1);
    check(markup.includes('href="https://e-house.e-digitshop.com/boutique"'),true);
    check(markup.includes('data-add-to-cart'),false);
    const source = read(script);
    const renderer = source.slice(source.indexOf('    function renderOtherProductsSection('),source.indexOf('    function renderQuickWhatsappSection('));
    const project = {hasAttribute: key => key === 'data-edigit-project'};
    const grid = {children:[project],insertAdjacentHTML(position,html) {
      check(position,'beforeend');
      for (const product of html.matchAll(/<article>(\d+)<\/article>/g)) {
        const child = {hasAttribute:()=>false,remove:()=>grid.children.splice(grid.children.indexOf(child),1)};
        grid.children.push(child);
      }
    }};
    const section = {querySelector: () => grid, set innerHTML(value) {throw Error('E-House must not be overwritten');}};
    const context = {products:Array.from({length:14},(_,i)=>i),currentPage:()=> 'index.php',insertSectionAfter:()=>section,productCard:i=>'<article>'+i+'</article>'};
    vm.runInNewContext(renderer,context);
    context.renderOtherProductsSection();
    check(grid.children.length,7);
    context.renderOtherProductsSection();
    check(grid.children.length,7);
    check(grid.children[0] === project,true);
    context.products=[];
    context.renderOtherProductsSection();
    check(grid.children.length,1);
    check(grid.children[0] === project,true);
  }
  for (const asset of ['logo-principal.png','hero-concept.webp']) {
    check(fs.readFileSync(path.join(root,'img/brand/e-house',asset)).equals(fs.readFileSync(path.join(root,'laravel/public/img/brand/e-house',asset))),true);
  }

  const laravelStore = read('laravel/public/js/bzzworld-store.js');
  const priceFormatter = laravelStore.slice(
    laravelStore.indexOf('    function formatPrice('),
    laravelStore.indexOf('    function formatBV(')
  );
  const priceContext = {
    priceForMarket: product => product.price,
    priceLabelForMarket: () => 'Sur devis',
    marketById: () => ({currency:'USD'}),
    activeMarketId:'rdc',
    activeCurrency:() => 'USD'
  };
  vm.runInNewContext(priceFormatter, priceContext);
  check(priceContext.formatPrice({price:12,category:'ventes-details'}).endsWith(' au détail'),true);
  check(priceContext.formatPrice({price:12,category:'nutrition'}).endsWith(' par set'),true);
  check(priceContext.formatPrice(12).endsWith(' au détail'),false);

  const fn = (name,next) => store.slice(store.indexOf('    function '+name+'('),store.indexOf('    function '+next+'('));
  const urls = {document:{baseURI:'https://example.test/shop/'},URL,productUrl:()=> './produit/angel-moon'};
  vm.runInNewContext(fn('productAbsoluteUrl','productWhatsappMessage'), urls);
  check(urls.productAbsoluteUrl({}), 'https://example.test/shop/produit/angel-moon');
  const makeNode = tag => ({tag,children:[],appendChild(x){this.children.push(x);},setAttribute(){},remove(){}});
  const form={children:[],querySelector:()=>null,insertBefore(x){this.children.unshift(x);}};
  const dom={document:{getElementById:()=>form,createElement:makeNode}};
  vm.runInNewContext(fn('showCheckoutConfirmation','buildCheckoutMessage'), dom);
  dom.showCheckoutConfirmation('ED-1','https://wa.me/123456?text=test',false,true);
  check(form.children[0].children.filter(x=>x.tag==='a').length,1);
  check(form.children[0].children.find(x=>x.tag==='a').target,'_self');
  check(form.children[0].children[1].textContent.includes('appuyez sur Envoyer'),true);
  check(form.children[0].children[1].textContent.includes('a été envoyée'),false);
  dom.showCheckoutConfirmation("", "https://wa.me/123456?text=test", false, false);
  check(form.children[0].children.filter(x=>x.tag==='a').length,0);
  // A successful API save opens WhatsApp only after recording the order and keeps
  // a fallback link. A failed save must retain the customer's basket.
  for(const mode of ['saved','failed','incomplete','offline']) {
    let clearCalls=0, confirmation=null, pending, recordedBeforeNavigation=false;
    const values={firstName:'Test',phone:'+243827712926',address1:'Test',legalAccepted:'1'};
    const location={set href(value){check(clearCalls,1);recordedBeforeNavigation=true;this.value=value;},get href(){return this.value||'';}};
    const context={window:{location,EDIGIT_API:mode==='offline'?null:{isAvailable:()=>true,createOrder:()=>{
      pending=mode==='failed'?Promise.reject(new Error('offline')):Promise.resolve({order:mode==='incomplete'?{}:{number:'ED-1'}});return pending;
    }}},FormData:class {get(k){return values[k]||'';}},getCart:()=>[{id:'a',quantity:1}],pricedSubtotal:()=>65,bvSubtotal:()=>25,
      hasQuoteItem:()=>false,discountSummary:()=>({total:65}),activeMarket:()=>({id:'rdc'}),activeMarketId:'rdc',
      buildCheckoutMessage:()=> 'test',whatsappOrderUrl:()=> 'https://wa.me/123456?text=test',showToast:()=>{},
      clearCheckoutAfterWhatsapp:(number,order,recorded,url)=>{clearCalls++;check(recorded,true);check(url,'https://wa.me/123456?text=test');},
      showCheckoutConfirmation:(...args)=>{confirmation=args;}};
    vm.runInNewContext(fn('submitCheckout','submitContactForm'),context);
    context.submitCheckout({querySelector:()=>null});
    await new Promise(resolve=>setImmediate(resolve));
    check(clearCalls,mode==='saved'?1:0);
    check(recordedBeforeNavigation,mode==='saved');
    check(location.href,mode==='saved'?'https://wa.me/123456?text=test':'');
    if(mode==='offline') check(confirmation[3],false);
  }
  const events={}; let cacheOpens=0;
  const sw={self:{registration:{scope:'https://example.test/'},location:{origin:'https://example.test'},addEventListener:(type,fn)=>{events[type]=fn;}},URL,Response,
    fetch:async()=>new Response('private',{status:200}),caches:{open:async()=>{cacheOpens++;return{put:async()=>{}};}}};
  vm.runInNewContext(read('service-worker.js'),sw);
  let reply=null;
  events.fetch({request:{method:'GET',url:'https://example.test/api/account',mode:'cors'},respondWith:p=>{reply=p;}});
  check(reply,null);check(cacheOpens,0);
  events.fetch({request:{method:'GET',url:'https://example.test/account.php',mode:'navigate'},respondWith:p=>{reply=p;}});
  await reply;check(cacheOpens,0);
  sw.fetch=async()=>new Response('not found',{status:404});
  events.fetch({request:{method:'GET',url:'https://example.test/produit/missing',mode:'navigate'},respondWith:p=>{reply=p;}});
  check((await reply).status,404);
  for(const preference of ['doNotTrack','globalPrivacyControl']) {
    let requests=0;const navigator={[preference]:preference==='doNotTrack'?'1':true};
    vm.runInNewContext(read('js/analytics.js'),{navigator,window:{fetch:()=>requests++}});
    check(requests,0);
  }
  const consultation = read('js/consultation.js');
  const serialization = consultation.slice(consultation.indexOf('    function serializeForm('), consultation.indexOf('    function validateEmail('));
  const formContext = {};
  vm.runInNewContext(serialization, formContext);
  const fields = [
    {name:'fullName',type:'text',value:' Test local ',tagName:'INPUT'},
    {name:'legalAccepted',type:'checkbox',checked:true,value:'1',tagName:'INPUT'},
    {name:'priceUsd',type:'hidden',value:'20',tagName:'INPUT'},
    {name:'unchecked',type:'checkbox',checked:false,value:'1',tagName:'INPUT'},
    {name:'disabled',type:'text',disabled:true,value:'hidden',tagName:'INPUT'},
    {name:'preferredDate',type:'date',value:'2026-10-01',tagName:'INPUT'},
    {name:'preferredTime',type:'time',value:'14:30',tagName:'INPUT'}
  ];
  check(JSON.stringify(formContext.serializeForm({elements:fields})), JSON.stringify({fullName:'Test local',legalAccepted:'1',priceUsd:'20',preferredDate:'2026-10-01',preferredTime:'14:30'}));
  fields[1].checked=false;
  check(formContext.serializeForm({elements:fields}).legalAccepted, undefined);
  let addedOrder=null, navigated={href:''};
  let clickHandler;
  const eventSource=store.slice(store.indexOf('    function wireEvents('), store.indexOf('    function wireEvents(')+store.slice(store.indexOf('    function wireEvents(')).indexOf('            var addButton'));
  const orderContext={document:{baseURI:'https://example.test/shop/',addEventListener:(event,fn)=>{clickHandler=fn;},querySelector:()=>({value:'3'})},window:{location:navigated},URL,
    addToCart:(id,quantity)=>{addedOrder={id,quantity};return true;},getCart:()=>[]};
  vm.runInNewContext(eventSource+'        });\n    }\nwireEvents();',orderContext);
  clickHandler({target:{closest:()=>({getAttribute:()=> 'example-product',classList:{contains:()=>true}})},preventDefault:()=>{}});
  check(addedOrder,{id:'example-product',quantity:'3'});
  check(navigated.href,'https://example.test/shop/checkout.php');
  console.log(`${checks} JavaScript regression checks passed.`);
}
run().catch(e=>{console.error(e);process.exitCode=1;});
