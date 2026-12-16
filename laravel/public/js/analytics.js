(function () {
    "use strict";
    if (navigator.doNotTrack === "1" || navigator.globalPrivacyControl || !window.fetch) return;
    var robots = document.querySelector('meta[name="robots"]');
    if (robots && /noindex/i.test(robots.content)) return;
    var path = window.location.pathname.replace(/\/$/, "");
    var last = path.split("/").pop().replace(/\.php$/, "");
    var pages = {"": "accueil", "index": "accueil", "main": "accueil", "shop": "boutique", "boutique": "boutique", "formations": "formations", "consultation": "consultations", "consultations": "consultations", "livres-ebooks": "ebooks", "annonces": "programme-bien-etre", "programme-bien-etre": "programme-bien-etre", "contact": "contact", "a-propos": "a-propos", "livraison-retours": "livraison"};
    var page = /\/produit\/[^/]+$/.test(path) || last === "product-details" ? "produits" : pages[last];
    if (!page) return;
    var sent = false;
    function count() {
        if (sent || document.visibilityState !== "visible") return;
        sent = true;
        // No cookies, identifiers, referrer, query string or personal data in payload.
        fetch(new URL("./api/analytics/pageview", document.baseURI).href, {
            method: "POST", credentials: "omit", referrerPolicy: "no-referrer",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({page: page}), keepalive: true
        }).catch(function () {});
        document.removeEventListener("visibilitychange", count);
    }
    count();
    if (!sent) document.addEventListener("visibilitychange", count);
})();
