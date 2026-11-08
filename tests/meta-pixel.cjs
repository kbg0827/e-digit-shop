const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('js/meta-pixel.js','utf8');
assert.equal(source,fs.readFileSync('laravel/public/js/meta-pixel.js','utf8'));
let checks=0;
function test(options={}) {
    const heads=[],bodies=[],cookies=[],events=[],listeners={},documentListeners={};
    const values=new Map();
    if(options.saved!==undefined)values.set('edigit_marketing_consent_v1',JSON.stringify(options.saved));
    function node(tag){return {tag,attrs:{},handlers:{},setAttribute(k,v){this.attrs[k]=v;},getAttribute(k){return this.attrs[k];},addEventListener(k,v){this.handlers[k]=v;},focus(){},remove(){this.removed=true;},querySelector(){return {focus(){}};}};}
    const document={currentScript:{src:'https://e-digitshop.com/js/meta-pixel.js'},visibilityState:'visible',readyState:'complete',
        createElement:node,head:{appendChild:n=>heads.push(n)},body:{appendChild:n=>bodies.push(n)},addEventListener:(k,v)=>documentListeners[k]=v};
    Object.defineProperty(document,'cookie',{set:v=>cookies.push(v)});
    const storage={getItem(k){if(options.noStorage)throw Error('blocked');return values.get(k)||null;},setItem(k,v){if(options.noStorage)throw Error('blocked');values.set(k,v);}};
    const window={location:new URL(options.url||'https://e-digitshop.com/boutique?fbclid=test'),addEventListener:(k,v)=>listeners[k]=v};
    const context={window,document,navigator:{doNotTrack:options.dnt||'0',globalPrivacyControl:options.gpc||false},localStorage:storage,URL,Date};
    vm.runInNewContext(source,context);
    const remote=()=>heads.filter(n=>n.tag==='script');
    const choose=value=>bodies[0].handlers.click({target:{closest:()=>({getAttribute:()=>value})}});
    function loaded(){const fbq=window.fbq;for(const args of fbq.queue)events.push(Array.from(args));fbq.callMethod=(...args)=>events.push(args);remote().at(-1).onload();}
    return {heads,bodies,cookies,events,window,remote,choose,loaded,values,listeners,documentListeners,document,context};
}
const pageviews=t=>t.events.filter(e=>e[0]==='trackSingle');
for(const url of ['https://e-digitshop.com/admin.php','https://e-digitshop.com/account.php','https://e-digitshop.com/shop-cart.php','https://e-digitshop.com/checkout.php','https://e-digitshop.com/login.php','https://e-digitshop.com/register.php','https://e-digitshop.com/consultation','https://e-digitshop.com/consultations','https://e-digitshop.com/annonces','https://e-digitshop.com/boutique?email=private','https://e-digitshop.com/boutique#token=private','http://localhost/boutique']){
    const t=test({url,saved:{choice:'granted',at:Date.now()}});assert.equal(t.remote().length,0);assert.equal(t.bodies.length,0);checks+=2;
}
for(const option of [{dnt:'1'},{gpc:true}]){const t=test({...option,saved:{choice:'granted',at:Date.now()}});assert.equal(t.remote().length,0);assert(t.bodies[0].hidden);assert(t.bodies[0].innerHTML.includes(' disabled'));checks+=3;}
for(const saved of [undefined,{choice:'granted',at:0},{choice:'granted',at:Date.now()+60000},{choice:'unknown',at:Date.now()}]){const t=test({saved});assert.equal(t.remote().length,0);assert.equal(t.bodies[0].hidden,false);checks+=2;}
const denied=test({saved:{choice:'denied',at:Date.now()}});assert.equal(denied.remote().length,0);assert(denied.bodies[0].hidden);checks+=2;
for(const noStorage of [false,true]){
    const t=test({noStorage});t.choose('granted');assert.equal(t.remote().length,1);assert.equal(pageviews(t).length,0);checks+=2;
    t.loaded();assert.deepEqual(pageviews(t),[['trackSingle','1519065654613674','PageView']]);checks++;
    assert(t.events.findIndex(e=>e[0]==='set'&&e[1]==='autoConfig'&&e[2]===false)<t.events.findIndex(e=>e[0]==='init'));checks++;
    assert.deepEqual(t.events.find(e=>e[0]==='init'),['init','1519065654613674']);checks++;
    t.choose('granted');assert.equal(pageviews(t).length,1);assert.equal(t.remote().length,1);checks+=2;
    t.choose('denied');assert.deepEqual(t.events.at(-1),['consent','revoke']);assert(t.cookies.some(c=>c.startsWith('_fbp=; Max-Age=0')));assert(t.cookies.some(c=>c.startsWith('_fbc=; Max-Age=0')));checks+=3;
}
const race=test();race.choose('granted');race.choose('denied');race.loaded();assert.equal(pageviews(race).length,0);checks++;
race.choose('granted');assert.equal(pageviews(race).length,1);checks++;
const hidden=test({saved:{choice:'granted',at:Date.now()}});hidden.document.visibilityState='hidden';hidden.loaded();assert.equal(pageviews(hidden).length,0);hidden.document.visibilityState='visible';hidden.documentListeners.visibilitychange();assert.equal(pageviews(hidden).length,1);checks+=2;
hidden.values.clear();hidden.listeners.storage({key:null});assert.deepEqual(hidden.events.at(-1),['consent','revoke']);assert.equal(hidden.bodies[0].hidden,false);checks+=2;
vm.runInNewContext(source,hidden.context);assert.equal(hidden.remote().length,1);checks++;
console.log(`${checks} Meta Pixel checks passed; no request sent to Meta during tests.`);
