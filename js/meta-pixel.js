(function () {
    "use strict";
    if (window.EDIGIT_META_PIXEL) return;
    var pixelId = "1519065654613674";
    var source = document.currentScript;
    if (!source || !source.src) return;
    var root = new URL("../", source.src);
    if (!window.location.pathname.startsWith(root.pathname)) return;
    var relative = window.location.pathname.slice(root.pathname.length).replace(/\/$/, "").replace(/\.php$/, "");
    var publicPage = /^(?:|index|main|shop|boutique|product-details|produit\/[a-z0-9-]+|categorie\/[a-z0-9-]+|contact|a-propos|formations|livres-ebooks|mentions-legales|confidentialite|cookies|conditions-vente|conditions-utilisation|livraison-retours)$/.test(relative);
    if (!publicPage || !/^(?:www\.)?e-digitshop\.(?:com|onlinewebshop\.net)$/.test(window.location.hostname)) return;
    var query = new URL(window.location.href).searchParams;
    var unsafeQuery = false;
    query.forEach(function (_, key) {
        if (!/^(?:market|category|page|sort|fbclid|utm_(?:source|medium|campaign|content|term|id))$/.test(key)) unsafeQuery = true;
    });
    if (unsafeQuery || /(?:token|password|email|session)=/i.test(window.location.hash)) return;

    var consentKey = "edigit_marketing_consent_v1";
    var lifetime = 180 * 24 * 60 * 60 * 1000;
    var choice = readChoice();
    var ready = false, loading = false, viewed = false, initialized = false;
    var banner, preferences;
    window.EDIGIT_META_PIXEL = {open: openChoices};

    function blocked() {
        return navigator.doNotTrack === "1" || navigator.globalPrivacyControl === true;
    }
    function readChoice() {
        try {
            var saved = JSON.parse(localStorage.getItem(consentKey));
            if (saved && (saved.choice === "granted" || saved.choice === "denied") &&
                Number.isFinite(saved.at) && saved.at <= Date.now() && Date.now() - saved.at < lifetime) return saved.choice;
        } catch (_) { /* A disabled storage never prevents shopping. */ }
        return "";
    }
    function saveChoice(next) {
        choice = next;
        try { localStorage.setItem(consentKey, JSON.stringify({choice: next, at: Date.now()})); } catch (_) {}
        if (next === "granted" && !blocked()) loadPixel();
        else revoke();
        banner.hidden = true;
        preferences.setAttribute("aria-expanded", "false");
        preferences.focus();
    }
    function clearPixelCookies() {
        ["_fbp", "_fbc"].forEach(function (name) {
            var expired = name + "=; Max-Age=0; Path=/; SameSite=Lax; Secure";
            document.cookie = expired;
            var parts = window.location.hostname.split(".");
            while (parts.length > 1) {
                document.cookie = expired + "; Domain=." + parts.join(".");
                parts.shift();
            }
        });
    }
    function revoke() {
        if (window.fbq) window.fbq("consent", "revoke");
        clearPixelCookies();
    }
    function pageView() {
        if (!ready || choice !== "granted" || blocked() || document.visibilityState !== "visible") return;
        window.fbq("consent", "grant");
        if (!initialized) {
            window.fbq("set", "autoConfig", false, pixelId);
            window.fbq.disablePushState = true;
            window.fbq("init", pixelId);
            initialized = true;
        }
        if (!viewed) {
            window.fbq("trackSingle", pixelId, "PageView");
            viewed = true;
        }
    }
    function loadPixel() {
        if (blocked() || choice !== "granted") return;
        if (ready) { pageView(); return; }
        if (loading) return;
        loading = true;
        if (!window.fbq) {
            var fbq = window.fbq = function () {
                if (fbq.callMethod) fbq.callMethod.apply(fbq, arguments);
                else fbq.queue.push(arguments);
            };
            if (!window._fbq) window._fbq = fbq;
            fbq.push = fbq;
            fbq.loaded = true;
            fbq.version = "2.0";
            fbq.queue = [];
        }
        window.fbq("consent", "revoke");
        var script = document.createElement("script");
        script.async = true;
        script.src = "https://connect.facebook.net/en_US/fbevents.js";
        script.referrerPolicy = "no-referrer";
        script.onload = function () { loading = false; ready = true; pageView(); };
        script.onerror = function () { loading = false; script.remove(); };
        document.head.appendChild(script);
    }
    function openChoices() {
        banner.hidden = false;
        preferences.setAttribute("aria-expanded", "true");
        banner.querySelector("button").focus();
    }
    function renderChoices() {
        var css = document.createElement("link");
        css.rel = "stylesheet";
        css.href = new URL("css/privacy-choices.css?v=20261108-pixel1", root).href;
        document.head.appendChild(css);
        banner = document.createElement("section");
        banner.id = "edigit-marketing-choices";
        banner.className = "edigit-privacy-banner";
        banner.setAttribute("role", "region");
        banner.setAttribute("aria-label", "Choix des cookies publicitaires");
        banner.innerHTML = '<h2>Votre choix pour les cookies publicitaires</h2>' +
            '<p>Avec votre accord, le pixel Meta mesure les visites issues de Facebook et Instagram. Meta peut recevoir la page visitée, des informations sur votre navigateur et votre adresse IP, et utiliser des cookies. Votre choix ne bloque pas les achats.</p>' +
            '<p><a href="' + new URL("cookies", root).href + '">En savoir plus</a>. Vous pouvez changer d’avis à tout moment avec « Cookies publicitaires ».</p>' +
            (blocked() ? '<p>Votre navigateur demande de ne pas être suivi : le pixel reste désactivé.</p>' : '') +
            '<div class="edigit-privacy-actions"><button type="button" data-marketing-choice="denied">Refuser</button><button type="button" data-marketing-choice="granted"' + (blocked() ? ' disabled' : '') + '>Accepter</button></div>';
        banner.addEventListener("click", function (event) {
            var button = event.target.closest("[data-marketing-choice]");
            if (button) saveChoice(button.getAttribute("data-marketing-choice"));
        });
        document.body.appendChild(banner);
        preferences = document.createElement("button");
        preferences.type = "button";
        preferences.className = "edigit-privacy-preferences";
        preferences.textContent = "Cookies publicitaires";
        preferences.setAttribute("aria-controls", banner.id);
        preferences.setAttribute("aria-expanded", choice || blocked() ? "false" : "true");
        preferences.addEventListener("click", openChoices);
        document.body.appendChild(preferences);
        banner.hidden = !!choice || blocked();
        if (choice === "granted" && !blocked()) loadPixel();
        else clearPixelCookies();
    }
    window.addEventListener("storage", function (event) {
        if (event.key !== consentKey && event.key !== null) return;
        choice = readChoice();
        if (choice === "granted" && !blocked()) loadPixel();
        else revoke();
        banner.hidden = !!choice || blocked();
    });
    document.addEventListener("visibilitychange", pageView);
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", renderChoices);
    else renderChoices();
})();
