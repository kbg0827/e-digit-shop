const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.join(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
let checks = 0;
const check = (actual, expected) => { assert.deepEqual(actual, expected); checks++; };
function extract(source, name) {
  const start = source.indexOf('    function ' + name + '(');
  assert(start >= 0, 'Missing function ' + name);
  const end = source.indexOf('\n    function ', start + 1);
  return source.slice(start, end < 0 ? source.lastIndexOf('})();') : end);
}
const store = read('js/bzzworld-store.js');
async function run() {
  for (const file of ['js/bzzworld-store.js', 'js/edigit-admin.js', 'js/edigit-account.js']) {
    const context = {URL, document: {baseURI: 'https://example.test/shop/'}};
    vm.runInNewContext(extract(read(file), 'safeLinkUrl'), context);
    for (const bad of ['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', 'vbscript:msgbox(1)',
      '//evil.test/file', '\\evil.test/file', 'https://user:secret@evil.test/', 'java\nscript:alert(1)',
      'http://evil.test/', 'https://evil.test/a b']) {
      check(context.safeLinkUrl(bad), file.includes('account') ? '#' : '');
    }
    check(context.safeLinkUrl('https://www.bzzworld.com/fr_af/products/'), 'https://www.bzzworld.com/fr_af/products/');
    check(context.safeLinkUrl('./consultation.php'), './consultation.php');
    if (!file.includes('account')) {
      vm.runInNewContext(extract(read(file), 'safeImageUrl'), context);
      for (const bad of ['https://evil.test/pixel.png', '../img/file.png', 'img/../../api/account.jpg',
        'img/photo.jpg?email=private', 'img/photo.svg#fragment', 'data:image/svg+xml,<svg/>', 'img/payload.php', 'javascript:alert(1)']) {
        check(context.safeImageUrl(bad), '');
      }
      check(context.safeImageUrl('img/products/angel-moon.jpg'), 'img/products/angel-moon.jpg');
    }
  }
  let requested, fetches = 0;
  const apiContext = {window: {location: new URL('https://example.test/shop/index.php')},
    document: {baseURI: 'https://example.test/shop/'}, URL, FormData,
    fetch: async (target, settings) => { requested = {target, settings}; fetches++;
      return {ok: true, text: async () => '{"products":[]}'}; }};
  vm.runInNewContext(read('js/edigit-api.js'), apiContext);
  const api = apiContext.window.EDIGIT_API;
  await api.catalog();
  check(requested.target, '/shop/api/catalog');
  check(requested.settings.cache, 'no-store');
  check(requested.settings.credentials, 'same-origin');
  check(requested.settings.redirect, 'error');
  for (const bad of ['https://evil.test/api/catalog', '//evil.test/api/catalog', '/api/../account.php',
    '/api/%2e%2e/admin', '/api/products/%2fadmin', '/api/products/%5cadmin']) {
    await assert.rejects(api.request(bad), /Adresse de service invalide/); checks++;
  }
  check(fetches, 1);
  apiContext.fetch = async () => ({ok: false, text: async () => '<h1>Database password: sensitive</h1>'});
  await assert.rejects(api.catalog(), error => !error.message.includes('password') && /Réponse serveur invalide/.test(error.message)); checks++;
  const context = {publicTestimonials: [
    {id: 1, approved: true, hasPublicationConsent: true},
    {id: 2, approved: false, hasPublicationConsent: true},
    {id: 3, approved: true, hasPublicationConsent: false},
    {id: 4, approved: true}, null
  ]};
  vm.runInNewContext(extract(store, 'currentTestimonials'), context);
  check(JSON.stringify(context.currentTestimonials()), JSON.stringify([{id: 1, approved: true, hasPublicationConsent: true}]));
  context.publicTestimonials = [];
  check(context.currentTestimonials().length, 0);
  let submitCalls = 0, resetCalls = 0;
  const values = {name: 'Test', message: 'Un retour client pour le test de validation.', legalAccepted: '1', publicationConsent: ''};
  const button = {disabled: false};
  const feedback = {};
  const form = {querySelector: () => button, reset: () => {resetCalls++;}};
  const submissionContext = {document: {getElementById: () => feedback, querySelector: () => button},
    FormData: class {get(name) {return values[name] || '';}}, publicTestimonials: [],
    renderTestimonialsSection: () => {}, showToast: () => {},
    window: {EDIGIT_API: {submitTestimonial: async () => {submitCalls++; return {testimonial: {id: 20, approved: false}};}}}};
  vm.runInNewContext(extract(store, 'submitTestimonialForm'), submissionContext);
  submissionContext.submitTestimonialForm(form);
  check(submitCalls, 0);
  values.publicationConsent = '1';
  submissionContext.submitTestimonialForm(form);
  await new Promise(resolve => setImmediate(resolve));
  check(submitCalls, 1); check(resetCalls, 1); check(submissionContext.publicTestimonials.length, 0);
  check(feedback.textContent.includes('en attente de validation'), true);
  const bookingFields = [
    {name: 'fullName', type: 'text', value: 'Test rendez-vous', tagName: 'INPUT'},
    {name: 'phone', type: 'tel', value: '+243827712926', tagName: 'INPUT'},
    {name: 'subject', value: 'Bien-être et usage des produits', tagName: 'SELECT'},
    {name: 'legalAccepted', type: 'checkbox', value: '1', checked: true, tagName: 'INPUT'},
    {name: 'priceUsd', type: 'hidden', value: '20', tagName: 'INPUT'}
  ];
  let bookingPayload, bookingRequests = 0, bookingResets = 0;
  const bookingButton = {disabled: false};
  const bookingFeedback = {};
  const bookingForm = {elements: bookingFields, dataset: {}, querySelector: () => bookingButton, reset: () => {bookingResets++;}};
  const bookingContext = {qs: () => bookingFeedback,
    window: {EDIGIT_API: {submitConsultation: async payload => {bookingPayload = payload; bookingRequests++;}}}};
  for (const name of ['serializeForm', 'validateEmail', 'showFeedback', 'resetFeedback', 'sendBooking']) {
    vm.runInNewContext(extract(read('js/consultation.js'), name), bookingContext);
  }
  bookingContext.sendBooking(bookingForm);
  await new Promise(resolve => setImmediate(resolve));
  check(bookingPayload.legalAccepted, true);
  check(typeof bookingPayload.legalAccepted, 'boolean');
  check(bookingRequests, 1); check(bookingResets, 1); check(bookingButton.disabled, false);
  bookingFields[3].checked = false;
  bookingContext.sendBooking(bookingForm);
  check(bookingRequests, 1); check(bookingFeedback.textContent.includes('confidentialité'), true);
  bookingFields[3].checked = true;
  bookingFields[3].value = 'true';
  bookingContext.sendBooking(bookingForm);
  check(bookingRequests, 1);
  const product = {id: 'test', name: 'Produit de test', category: 'beauty', description: 'Description'};
  const details = {innerHTML: ''};
  const detailContext = {document: {querySelector: () => details}, currentProductId: () => product.id, byId: () => product,
    products: [product], activeMarket: () => ({label: 'RDC', currency: 'USD'}), contactByRole: () => ({label: 'Support'}),
    productWhatsappUrl: () => 'https://wa.me/123456?text=test', setPageMeta: () => {}, productImage: () => '',
    categoryLabel: value => value, stockLabel: () => 'En stock', formatBV: () => '25 BV', formatPrice: () => '65 USD',
    productSourceUrl: () => 'https://example.test/source', config: {orderEmail: 'support@example.test'},
    productHighlights: () => [], productCard: () => '', applyBackgrounds: () => {}};
  if (store.includes('    function productAssistantMarkup(')) {
    for (const name of ['hasVerifiedProductComposition', 'productAssistantMarkup']) {
      vm.runInNewContext(extract(store, name), detailContext);
    }
  }
  for (const name of ['escapeHtml', 'renderProductDetails']) vm.runInNewContext(extract(store, name), detailContext);
  for (const category of ['beauty', 'nutrition', 'living']) {
    product.category = category;
    detailContext.renderProductDetails();
    check(details.innerHTML.includes('Consultez la composition, les allergènes et les précautions'), true);
    check(details.innerHTML.includes('consultez un professionnel qualifié'), true);
  }
  const storage = new Map([['bzz_checkout_values_v1', '{"phone":"private"}'], ['edigit_last_order_v1', '{"customer":"private"}']]);
  const privacy = {checkoutDraft: null, checkoutDraftKey: 'bzz_checkout_values_v1', checkoutReceiptKey: 'edigit_checkout_receipt_v1', appliedDiscountKey: 'edigit_applied_discount_v1',
    Date, sessionStorage: {getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value), removeItem: key => storage.delete(key)}};
  for (const name of ['saveCheckoutDraft', 'loadCheckoutDraft', 'clearCheckoutDraft']) vm.runInNewContext(extract(store, name), privacy);
  privacy.saveCheckoutDraft({name: 'Private', phone: '0123456789', address1: 'Private address'});
  check(privacy.loadCheckoutDraft().phone, '0123456789');
  check(storage.size, 0);
  privacy.clearCheckoutDraft(); check(privacy.loadCheckoutDraft(), null);
  for (const name of ['saveCart', 'renderCartCount', 'renderCartPage', 'renderCheckoutPage', 'renderHeader', 'syncMarketControls',
    'showCheckoutConfirmation', 'removeLocalValue']) privacy[name] = () => {};
  vm.runInNewContext(extract(store, 'clearCheckoutAfterWhatsapp'), privacy);
  privacy.clearCheckoutAfterWhatsapp('ED-TEST', {customer: {phone: 'private'}}, true, 'https://wa.me/123456?text=private');
  const receipt = JSON.parse(storage.get('edigit_checkout_receipt_v1'));
  check(Object.keys(receipt).sort().join(','), 'expiresAt,number');
  check(receipt.number, 'ED-TEST');
  check([...storage.values()].join('').includes('private'), false);
  const events = {}; let opens = 0, puts = 0;
  const sw = {self: {registration: {scope: 'https://example.test/shop/'}, location: {origin: 'https://example.test'},
    addEventListener: (event, fn) => {events[event] = fn;}}, URL, Response,
    fetch: async () => ({ok: true, redirected: false, type: 'basic', headers: {get: () => ''}, clone: () => ({})}),
    caches: {open: async () => {opens++; return {put: async () => {puts++;}, match: async () => null};}}};
  vm.runInNewContext(read('service-worker.js'), sw);
  for (const url of ['api/account', 'api/admin/orders', 'js/app.js?email=private', 'img/file.php', '../js/app.js']) {
    let response;
    events.fetch({request: {method: 'GET', url: new URL(url, 'https://example.test/shop/').href, mode: 'cors'}, respondWith: promise => {response = promise;}});
    check(response, undefined);
  }
  let response;
  events.fetch({request: {method: 'GET', url: 'https://example.test/shop/js/app.js', mode: 'cors'}, respondWith: promise => {response = promise;}});
  await response; check(puts, 1);
  sw.fetch = async () => ({ok: true, redirected: false, type: 'basic', headers: {get: () => 'private, no-store'}, clone: () => ({})});
  events.fetch({request: {method: 'GET', url: 'https://example.test/shop/js/private.js', mode: 'cors'}, respondWith: promise => {response = promise;}});
  await response; check(puts, 1); check(opens, 1);
  console.log(`${checks} frontend security checks passed.`);
}
run().catch(error => { console.error(error); process.exitCode = 1; });
