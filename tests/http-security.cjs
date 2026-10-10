'use strict';
const assert = require('node:assert/strict');
const base = process.env.EDIGIT_TEST_BASE || 'http://127.0.0.1:8765';
if (!['127.0.0.1', 'localhost', '[::1]'].includes(new URL(base).hostname)) throw new Error('Tests actifs réservés à un serveur local isolé.');
let checks = 0;
function check(value, name) { assert.ok(value, name); checks++; }
async function request(path, options) { return fetch(base + path, {...options, redirect:'manual'}); }
async function run() {
  const pages = ['/', '/boutique', '/produit/angel-moon', '/mentions-legales', '/confidentialite', '/conditions-vente', '/conditions-utilisation', '/livraison-retours', '/cookies', '/annonces', '/consultations', '/login.php', '/register.php', '/checkout.php', '/account.php', '/admin.php'];
  const nonces = new Set();
  for (const path of pages) {
    const response = await request(path);
    check(response.status === 200, path + ' status');
    check(response.headers.get('x-content-type-options') === 'nosniff', path + ' nosniff');
    check(response.headers.get('x-frame-options') === 'DENY', path + ' frames');
    check(response.headers.get('cross-origin-opener-policy') === 'same-origin', path + ' opener');
    const csp = response.headers.get('content-security-policy') || '';
    check(csp.includes("script-src-attr 'none'") && !/script-src[^;]*unsafe-inline/.test(csp), path + ' CSP');
    const nonce = csp.match(/'nonce-([^']+)'/)[1];
    check(!nonces.has(nonce), 'fresh CSP nonce'); nonces.add(nonce);
    const body = await response.text();
    check(!body.includes('fonts.googleapis.com') && !body.includes('jquery-3.3.1'), path + ' local updated dependencies');
    for (const script of body.matchAll(/<script\b([^>]*)>/g)) {
      check(/\bsrc=/.test(script[1]) || (script[1].includes('application/ld+json') && script[1].includes(nonce)), path + ' script permission');
    }
    if (/\/(?:admin|account|login|register|checkout)\.php/.test(path)) check((response.headers.get('cache-control') || '').includes('no-store'), path + ' private');
  }
  for (const path of ['/php-api/.env','/php-api/config.php','/includes/seo.php','/tests/env.testing','/var/analytics','/releases/test.zip','/AUDIT_LEGAL_2026-09-28.md','/edigit-diagnostic.php']) {
    const response = await request(path); check([403,404].includes(response.status), path + ' inaccessible');
  }
  const missing = await request('/absent-test'); check(missing.status === 404, 'custom 404');
  const cross = await request('/api/auth/login', {method:'POST',headers:{Origin:'https://evil.test','Content-Type':'application/json'},body:'{}'});
  check(cross.status === 403, 'cross-origin mutation rejected');
  const broken = await request('/api/health'); check(broken.status === 503, 'isolated unavailable DB fails safely');
  const error = await broken.text(); check(!/PDOException|SQLSTATE|password|DB_HOST|stack|C:\\/i.test(error), 'no internals in API error');
  check(broken.headers.get('content-type').includes('application/json'), 'JSON API error');
  check((broken.headers.get('cache-control') || '').includes('no-store'), 'API no-store');
  const oversized = await request('/api/analytics/pageview', {method:'POST',headers:{Origin:base,'Content-Type':'application/json'},body:JSON.stringify({page:'a'.repeat(300)})});
  check(oversized.status === 413, 'oversized analytics rejected');
  console.log(`${checks} HTTP security checks passed (isolated DB intentionally unavailable).`);
}
run().catch(error => { console.error(error.message); process.exitCode = 1; });
