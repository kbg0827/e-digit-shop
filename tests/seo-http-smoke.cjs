const assert = require('node:assert/strict');

const base = process.env.SEO_TEST_URL || 'http://127.0.0.1:8765';

async function request(path) {
    const response = await fetch(new URL(path, base), {redirect: 'manual', signal: AbortSignal.timeout(15000)});
    return {status: response.status, location: response.headers.get('location'), body: await response.text()};
}

function canonical(html) {
    return html.match(/<link rel="canonical" href="([^"]+)"/)?.[1] || '';
}

function robots(html) {
    return html.match(/<meta name="robots" content="([^"]+)"/)?.[1] || '';
}

(async () => {
    const home = await request('/');
    assert.equal(home.status, 200);
    assert.equal(canonical(home.body), `${base}/`);
    assert.equal(robots(home.body), 'noindex,follow');
    assert.match(home.body, /href="[^"]*\/categorie\/nutrition"/);
    assert.match(home.body, /href="[^"]*\/produit\/angel-moon"/);
    assert.match(home.body, /id="bzz-other-products"/);
    assert.equal((home.body.match(/data-edigit-project="e-house"/g) || []).length, 1);
    assert.match(home.body, /href="https:\/\/e-house\.e-digitshop\.com\/boutique"/);
    assert.match(home.body, /src="img\/brand\/e-house\/logo-principal\.png"/);
    assert.equal((await request('/img/brand/e-house/logo-principal.png')).status, 200);
    assert.equal((await request('/img/brand/e-house/hero-concept.webp')).status, 200);

    const shop = await request('/boutique');
    assert.equal(shop.status, 200);
    assert.equal(canonical(shop.body), `${base}/boutique`);
    assert.match(shop.body, /href="[^"]*\/categorie\/nutrition"/);
    assert.match(shop.body, /href="[^"]*\/produit\/alpha-meta"/);

    const category = await request('/categorie/nutrition');
    assert.equal(category.status, 200);
    assert.equal(canonical(category.body), `${base}/categorie/nutrition`);
    assert.match(category.body, /<h1>Nutrition : catalogue et prix<\/h1>/);

    const product = await request('/produit/alpha-meta');
    assert.equal(product.status, 200);
    assert.equal(canonical(product.body), `${base}/produit/alpha-meta`);
    const schema = [...product.body.matchAll(/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/gs)]
        .map((match) => JSON.parse(match[1]));
    const productSchema = schema.find((item) => item['@type'] === 'Product');
    assert.equal(productSchema.name, 'Alpha Meta');
    assert.equal(productSchema.offers.priceCurrency, 'USD');
    assert.ok(Number(productSchema.offers.price) > 0);

    const oldSlug = await request('/produit/ebook-manuel-d-accompagnement-bzzworld');
    assert.equal(oldSlug.status, 301);
    assert.equal(oldSlug.location, `${base}/produit/ebook-manuel-daccompagnement-bzzworld`);
    const oldPhp = await request('/index.php');
    assert.equal(oldPhp.status, 301);
    assert.equal(oldPhp.location, '/');
    const filtered = await request('/boutique?search=alpha');
    assert.equal(filtered.status, 200);
    assert.equal(robots(filtered.body), 'noindex,follow');
    assert.equal(canonical(filtered.body), `${base}/boutique`);
    const unknown = await request('/categorie/categorie-inconnue');
    assert.equal(unknown.status, 404);
    assert.equal(robots(unknown.body), 'noindex,follow');

    const robotsText = await request('/robots.txt');
    assert.equal(robotsText.status, 200);
    assert.match(robotsText.body, /Disallow: \/\n/);
    const sitemap = await request('/sitemap.xml');
    assert.equal(sitemap.status, 200);
    assert.match(sitemap.body, new RegExp(`<loc>${base}/categorie/nutrition<\\/loc>`));
    assert.match(sitemap.body, new RegExp(`<loc>${base}/produit/alpha-meta<\\/loc>`));
    assert.doesNotMatch(sitemap.body, /<loc>[^<]*\.php<\/loc>/);
    const urls = [...sitemap.body.matchAll(/<loc>([^<]+)<\/loc>/g)].map((match) => match[1]);
    assert.equal(urls.length, new Set(urls).size);

    const consultation = await request('/consultation');
    assert.equal(consultation.status, 200);
    assert.equal(canonical(consultation.body), `${base}/consultation`);
    const formations = await request('/formations');
    assert.equal(formations.status, 200);
    assert.equal(canonical(formations.body), `${base}/formations`);
    const collection = [...formations.body.matchAll(/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/gs)]
        .map(match => JSON.parse(match[1])).find(item => item['@type'] === 'CollectionPage');
    assert.equal(collection.mainEntity.itemListElement.length, 4);
    for (const {item} of collection.mainEntity.itemListElement) {
        const url = new URL(item.url);
        assert.equal(item['@type'], 'Course');
        assert.equal(url.origin + url.pathname, canonical(formations.body));
        assert.ok(url.hash.length > 1 && formations.body.includes(`id="${url.hash.slice(1)}"`));
        assert.ok(formations.body.includes(`href="${item.url}"`));
    }
    console.log(`SEO HTTP OK: accueil, boutique, catégorie, produit, redirections, noindex local, robots et ${urls.length} URL du sitemap.`);
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
