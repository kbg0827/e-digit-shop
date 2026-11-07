(function () {
    "use strict";

    var adminProductsKey = "edigit_admin_products_v1";
    var discountsKey = "edigit_discount_codes_v1";
    var appliedDiscountKey = "edigit_applied_discount_v1";
    var marketKey = "bzzworld_market_v1";
    var categories = window.BZZWORLD_CATEGORIES || [];
    var config = window.BZZWORLD_STORE_CONFIG || {};
    var markets = window.BZZWORLD_MARKETS || [];
    var siteContacts = window.EDIGIT_SITE_CONTACTS || [
        { name: "Aimee Silvie Nana", role: "Conseillère", phone: "+243991768556", label: "+243 991 768 556" },
        { name: "Responsable livraison", role: "Livraison", phone: "+243899115285", label: "+243 899 115 285" },
        { name: "Traitement des commandes", role: "Commandes", phone: "+243849268413", label: "+243 849 268 413" }
    ];
    var socialLinks = window.EDIGIT_SOCIAL_LINKS || {
        facebook: { label: "E-Digit Officiel", url: "https://www.facebook.com/EDigitOfficiel" },
        instagram: { label: "@e_digit_officiel", url: "https://www.instagram.com/e_digit_officiel/" }
    };
    var defaultWhatsappMessage = window.EDIGIT_WHATSAPP_DEFAULT_MESSAGE || "Bonjour E-Digit Shop, je suis intéressé par vos produits. J'aimerais avoir plus d'informations.";
    var publicTestimonials = [];
    var testimonialCarouselTimer = null;
    var activeMarketId = initialMarketId();
    var products = loadCatalogProducts(window.BZZWORLD_PRODUCTS || []);
    var backendDiscounts = null;
    var promotionCountries = {};
    var deliveryRates = [];
    var deliveryChoiceKey = "edigit_delivery_choice_v1";
    var deliverySelection = loadDeliveryChoice();
    var promotionSelection = {country: activeMarketId === "rdc" ? "CD" : (activeMarketId === "usa" ? "US" : "")};
    var promotionClockOffset = 0;
    var lastPromotionSignature = "";
    var storeTitle = "E-Digit shop";
    var brandLogo = "img/brand/e-digit-logo-wide.png";
    var brandHero = "img/brand/e-digit-brand-hero.png";
    var cartKey = "bzzworld_cart_v1";
    var checkoutDraftKey = "bzz_checkout_values_v1";
    var checkoutReceiptKey = "edigit_checkout_receipt_v1";
    var checkoutDraft = null;
    var checkoutReceipt = null;
    var accountCustomerCache = null;
    var accountCustomerPromise = null;
    var shopState = {
        category: getQueryParam("category") || "all",
        search: getQueryParam("search") || "",
        sort: "featured"
    };
    var homeProductCategory = "all";
    var homeHeroIndex = 0;
    var homeHeroTimer = null;
    var homeHeroTransitionTimer = null;
    var homeHeroPauseUntil = 0;

    function getQueryParam(name) {
        return new URLSearchParams(window.location.search).get(name);
    }

    function currentPage() {
        var parts = window.location.pathname.split("/").filter(Boolean);
        var last = parts[parts.length - 1] || "index.php";
        var previous = parts[parts.length - 2] || "";
        var aliases = {
            "boutique": "shop.php",
            "consultation": "consultation.php",
            "contact": "contact.php",
            "a-propos": "a-propos.php",
            "formations": "formations.php",
            "consultations": "consultations.php",
            "livres-ebooks": "livres-ebooks.php",
            "annonces": "annonces.php",
            "livraison-retours": "livraison-retours.php",
            "mentions-legales": "mentions-legales.php",
            "confidentialite": "confidentialite.php",
            "conditions-vente": "conditions-vente.php",
            "conditions-utilisation": "conditions-utilisation.php",
            "cookies": "cookies.php"
        };

        if (previous === "produit") {
            return "product-details.php";
        }
        if (previous === "categorie") {
            return "shop.php";
        }
        if (aliases[last] || /\.php$/i.test(last)) {
            return aliases[last] || last;
        }
        return "index.php";
    }

    function currentProductId() {
        var requested = getQueryParam("product");
        var parts;
        var match;

        if (requested) {
            match = products.find(function (product) {
                return product.id === requested || product.slug === requested || slugify(product.name) === requested;
            });
            return match ? match.id : requested;
        }

        parts = window.location.pathname.split("/").filter(Boolean);
        if (parts.length >= 2 && parts[parts.length - 2] === "produit") {
            requested = decodeURIComponent(parts[parts.length - 1]);
            match = products.find(function (product) {
                return product.id === requested || product.slug === requested || slugify(product.name) === requested;
            });
            return match ? match.id : requested;
        }

        return "";
    }

    function productUrl(productOrId) {
        var id = typeof productOrId === "string" ? productOrId : (productOrId && productOrId.id);
        var product = typeof productOrId === "string" ? byId(productOrId) : productOrId;
        var slug = product && product.slug ? product.slug : (product && product.name ? slugify(product.name) : id);
        return "./produit/" + encodeURIComponent(slug || "produit");
    }

    function slugify(value) {
        return String(value || "produit")
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-+|-+$/g, "") || "produit";
    }

    function toOptionalNumber(value) {
        if (value === null || typeof value === "undefined" || value === "") {
            return null;
        }

        var number = Number(value);
        return Number.isFinite(number) ? number : null;
    }

    function normalizeCode(value) {
        return String(value || "")
            .trim()
            .toUpperCase()
            .replace(/\s+/g, "-");
    }

    function normalizeMarketId(value) {
        var id = String(value || "").trim().toLowerCase();
        return markets.some(function (market) {
            return market.id === id;
        }) ? id : (config.defaultMarket || "rdc");
    }

    function initialMarketId() {
        var requested = getQueryParam("market") || readLocalValue(marketKey) || config.defaultMarket || "rdc";
        return normalizeMarketId(requested);
    }

    function marketById(id) {
        var normalized = normalizeMarketId(id);
        return markets.find(function (market) {
            return market.id === normalized;
        }) || markets[0] || {
            id: "rdc",
            label: "RDC",
            country: "République démocratique du Congo",
            currency: config.currency || "USD",
            currencyLabel: config.currency || "USD"
        };
    }

    function activeMarket() {
        return marketById(activeMarketId);
    }

    function normalizePriceMap(prices) {
        var output = {};
        Object.keys(prices || {}).forEach(function (key) {
            var amount = toOptionalNumber(prices[key]);
            if (amount !== null) {
                output[key] = amount;
            }
        });
        return output;
    }

    function normalizeDiscount(discount) {
        var normalized = Object.assign({}, discount || {});
        normalized.code = normalizeCode(normalized.code);
        normalized.type = ["fixed", "gift"].indexOf(normalized.type) >= 0 ? normalized.type : "percent";
        normalized.value = Math.max(toOptionalNumber(normalized.value) || 0, 0);
        normalized.note = normalized.note || "";
        normalized.active = normalized.active !== false;
        return normalized;
    }

    function normalizeProduct(product, index) {
        var normalized = Object.assign({}, product || {});
        normalized.id = normalized.id || slugify(normalized.name || ("produit-" + index));
        normalized.name = normalized.name || "Produit E-Digit";
        normalized.category = normalized.category || "nutrition";
        normalized.badge = normalized.badge || categoryLabel(normalized.category);
        normalized.price = toOptionalNumber(normalized.price);
        normalized.prices = normalizePriceMap(normalized.prices || normalized.priceByMarket);
        if (normalized.price !== null && typeof normalized.prices.rdc === "undefined") {
            normalized.prices.rdc = normalized.price;
        }
        normalized.bv = toOptionalNumber(normalized.bv);
        normalized.quantity = toOptionalNumber(normalized.quantity);
        normalized.stock = normalized.stock || "A confirmer";
        normalized.short = normalized.short || "";
        normalized.description = normalized.description || normalized.short || "";
        normalized.highlights = Array.isArray(normalized.highlights) ? normalized.highlights : [];
        normalized.image = safeImageUrl(normalized.image);
        normalized.sourceUrl = safeLinkUrl(normalized.sourceUrl);
        normalized.priceLabel = normalized.price === null ? (normalized.priceLabel || "Sur devis") : "";
        normalized.active = normalized.active !== false;
        return normalized;
    }

    function loadCatalogProducts(baseProducts) {
        // Historical admin browser data must never override the public catalogue.
        removeLocalValue(adminProductsKey);
        removeLocalValue(discountsKey);
        return (Array.isArray(baseProducts) ? baseProducts : []).map(normalizeProduct).filter(function (product) {
            return product.active !== false;
        });
    }

    function loadDiscounts() {
        if (Array.isArray(backendDiscounts)) {
            return backendDiscounts.map(normalizeDiscount).filter(function (discount) {
                return discount.active !== false && discount.code && discount.value > 0;
            });
        }

        return [];
    }

    function applyBackendCatalog(payload) {
        if (!payload || !Array.isArray(payload.products)) {
            return;
        }

        config = Object.assign({}, config, payload.config || {});
        categories = Array.isArray(payload.categories) && payload.categories.length ? payload.categories : categories;
        markets = Array.isArray(payload.markets) && payload.markets.length ? payload.markets : markets;
        products = payload.products.map(normalizeProduct).filter(function (product) {
            return product.active !== false;
        });
        backendDiscounts = Array.isArray(payload.discounts) ? payload.discounts : [];
        promotionCountries = payload.promotionCountries || {};
        deliveryRates = Array.isArray(payload.deliveryRates) ? payload.deliveryRates : [];
        var serverTime = Date.parse(payload.serverTime);
        promotionClockOffset = Number.isFinite(serverTime) ? serverTime - Date.now() : 0;
        activeMarketId = normalizeMarketId(activeMarketId);
        writeLocalValue(marketKey, activeMarketId);
    }

    function loadBackendCatalog() {
        if (!window.EDIGIT_API || !window.EDIGIT_API.isAvailable()) {
            return Promise.resolve(false);
        }

        return window.EDIGIT_API.catalog().then(function (payload) {
            applyBackendCatalog(payload);
            renderPricingSurfaces(captureCheckoutValues());
            applyBackgrounds(document);
            return true;
        }).catch(function () {
            return false;
        });
    }

    function promotionContext() {
        return {country: promotionSelection.country,
            market: activeMarketId, bv: bvSubtotal(getCart()), containsQuote: hasQuoteItem(getCart())};
    }

    function promotionEligible(offer, context, instant) {
        var rules = offer.rules || {};
        var info = promotionCountries[context.country];
        if (!offer.active || context.bv < Number(rules.minBv || 0)) return false;
        if ((rules.countries || []).length && (!info || rules.countries.indexOf(context.country) < 0 || info.market !== context.market)) return false;
        var parts = new Intl.DateTimeFormat("en-CA", {timeZone: info ? info.timezone : "Africa/Lagos", year: "numeric", month: "2-digit", day: "2-digit"}).formatToParts(instant || new Date(Date.now() + promotionClockOffset));
        var part = function (type) { return parts.find(function (p) { return p.type === type; }).value; };
        var today = part("year") + "-" + part("month") + "-" + part("day");
        return (!rules.startsOn || today >= rules.startsOn) && (!rules.endsOn || today <= rules.endsOn);
    }

    function promotionGiftLabel(gift, quantity) {
        if (quantity <= 1) return gift;
        if (/^1 (carton|boîte|set)(?=\s|$)/.test(gift)) return gift.replace(/^1 (carton|boîte|set)(?=\s|$)/, function (_, unit) { return quantity + ' ' + unit + 's'; });
        return quantity + ' × ' + gift;
    }

    function activeDiscount() {
        return discountSummary(pricedSubtotal(getCart())).discount;
    }

    function discountAmount(discount, subtotal) {
        if (!discount || discount.type === "gift" || subtotal <= 0) return 0;
        return Math.round(Math.min(discount.type === "fixed" ? discount.value : subtotal * discount.value / 100, subtotal) * 100) / 100;
    }

    function loadDeliveryChoice() {
        try {
            var value = JSON.parse(sessionStorage.getItem("edigit_delivery_choice_v1") || "{}");
            return {included: value.included === true, rateId: typeof value.rateId === "string" && /^[a-z-]{1,120}$/.test(value.rateId) ? value.rateId : ""};
        } catch (error) { return {included: false, rateId: ""}; }
    }

    function saveDeliveryChoice() {
        try { sessionStorage.setItem(deliveryChoiceKey, JSON.stringify(deliverySelection)); } catch (error) {}
    }

    function deliverySummary(choice) {
        choice = choice || deliverySelection;
        if (!choice.included || activeMarketId !== "rdc") return {included: false, fee: 0};
        var rate = deliveryRates.find(function (item) { return item.id === choice.rateId && item.active !== false; });
        if (!rate || [5, 10].indexOf(Number(rate.amount)) < 0) return {included: true, fee: 0, error: "Choisissez une commune avec un tarif disponible."};
        return {included: true, fee: Number(rate.amount), rateId: rate.id, commune: rate.commune, city: "Kinshasa", currency: "USD"};
    }

    function deliveryFeeLabel(delivery) {
        return delivery.error ? "À confirmer" : (delivery.included ? formatPrice(delivery.fee) : "Non incluse");
    }

    function deliveryFieldsMarkup() {
        var applicable = activeMarketId === "rdc" && deliveryRates.length > 0;
        var included = applicable && deliverySelection.included;
        return '<div class="bzz-discount-box bzz-delivery-fields"><h6>Livraison à Kinshasa</h6>' +
            '<label class="bzz-delivery-choice"><input type="checkbox" name="includeDelivery" value="1" data-delivery-field' + (included ? ' checked' : '') + (applicable ? '' : ' disabled') + '><span>Inclure les frais de livraison dans mon total</span></label>' +
            '<label for="delivery-commune">Commune de livraison</label><select id="delivery-commune" name="deliveryRateId" data-delivery-field' + (applicable ? '' : ' disabled') + (included ? ' required' : '') + '><option value="">Choisir votre commune</option>' +
            deliveryRates.filter(function (rate) { return rate.active !== false; }).map(function (rate) {
                return '<option value="' + escapeHtml(rate.id) + '"' + (rate.id === deliverySelection.rateId ? ' selected' : '') + '>' + escapeHtml(rate.commune + ' — ' + (rate.amount === null ? 'à confirmer' : rate.amount + ' USD')) + '</option>';
            }).join('') + '</select><p data-delivery-status>' + (applicable ? '5 USD en zone proche ou 10 USD en zone éloignée. Un seul forfait par commande.' : 'La livraison pour ce pays ou cette destination sera confirmée par notre équipe.') + '</p></div>';
    }

    function discountSummary(subtotal, selection, deliveryChoice) {
        var requested = normalizeCode(readLocalValue(appliedDiscountKey));
        var context = Object.assign(promotionContext(), selection || {});
        var best = null, amount = 0, gifts = [];
        loadDiscounts().forEach(function (offer) {
            var rules = offer.rules || {};
            if ((!rules.automatic && offer.code !== requested) || !promotionEligible(offer, context)) return;
            if (offer.type === "gift") {
                var quantity = Number(rules.minBv) > 0 ? Math.floor(context.bv / Number(rules.minBv)) : 1;
                gifts.push({code: offer.code, label: promotionGiftLabel(rules.gift, quantity), quantity: quantity});
            } else if (discountAmount(offer, subtotal) > amount) {
                best = offer;
                amount = discountAmount(offer, subtotal);
            }
        });
        var delivery = deliverySummary(deliveryChoice);
        return {discount: best, amount: amount, gifts: gifts, delivery: delivery, total: Math.max(subtotal - amount + delivery.fee, 0)};
    }

    function promotionFieldsMarkup() {
        var choices = Object.keys(promotionCountries).filter(function (code) { return promotionCountries[code].market === activeMarketId; });
        return '<div class="bzz-discount-box bzz-promotion-fields"><h6>Promotions automatiques</h6>' +
            '<p>Les offres éligibles sont appliquées automatiquement selon les BV, le pays et leur validité. Un cadeau par tranche complète de BV prévue par l’offre.</p>' +
            '<label for="promotion-country">Pays de la promotion</label><select id="promotion-country" name="promotionCountry" data-promotion-field><option value="">Choisir le pays</option>' +
            choices.map(function (code) { return '<option value="' + code + '"' + (promotionSelection.country === code ? ' selected' : '') + '>' + escapeHtml(promotionCountries[code].label) + '</option>'; }).join('') + '</select>' +
            '<p>Exemple : pour une offre à 100 BV, 200 BV donnent droit à 2 cadeaux.</p></div>';
    }

    function promotionSummaryMarkup(pricing) {
        var text = (pricing.gifts || []).map(function (gift) {
            return '<p><strong>Cadeau offert : ' + escapeHtml(gift.label) + '</strong><br>Code automatique : ' + escapeHtml(gift.code) + '</p>';
        }).join('');
        if (pricing.discount) text += '<p>Code ' + escapeHtml(pricing.discount.code) + (pricing.discount.rules && pricing.discount.rules.automatic ? ' appliqué automatiquement' : '') + ' : −' + escapeHtml(formatPrice(pricing.amount)) + '</p>';
        if (!text) text = '<p>Aucune promotion éligible pour ce panier. Vérifiez le seuil BV, le pays et les dates.</p>';
        var deadlines = loadDiscounts().filter(function (offer) { return pricing.gifts.some(function (gift) { return gift.code === offer.code; }) || (pricing.discount && pricing.discount.code === offer.code); }).map(function (offer) { return offer.rules && offer.rules.endsOn; }).filter(Boolean);
        if (deadlines.length) text += '<p>Valable jusqu’au ' + escapeHtml(deadlines.sort()[0].split('-').reverse().join('/')) + ' inclus, heure du pays.</p>';
        return text;
    }

    function refreshPromotionResults() {
        if (!document.querySelector('[data-promotion-summary]')) return;
        var subtotal = pricedSubtotal(getCart());
        var pricing = discountSummary(subtotal);
        var signature = JSON.stringify([activeMarketId, subtotal, pricing]);
        if (signature === lastPromotionSignature) return;
        lastPromotionSignature = signature;
        var codeInput = document.getElementById("bzz-discount-code");
        var automatic = pricing.discount && pricing.discount.rules && pricing.discount.rules.automatic;
        if (codeInput && (automatic || codeInput.getAttribute("data-auto-discount") === "true")) {
            codeInput.value = automatic ? pricing.discount.code : "";
            codeInput.setAttribute("data-auto-discount", automatic ? "true" : "false");
        }
        document.querySelectorAll('[data-promotion-summary]').forEach(function (node) { node.innerHTML = promotionSummaryMarkup(pricing); });
        document.querySelectorAll('[data-pricing-discount]').forEach(function (node) { node.textContent = pricing.discount ? '−' + formatPrice(pricing.amount) : formatPrice(0); });
        document.querySelectorAll('[data-pricing-total]').forEach(function (node) { node.textContent = hasQuoteItem(getCart()) || pricing.delivery.error ? 'À confirmer' : formatPrice(pricing.total); });
        document.querySelectorAll('[data-delivery-fee]').forEach(function (node) { node.textContent = deliveryFeeLabel(pricing.delivery); });
        document.querySelectorAll('[data-total-label]').forEach(function (node) { node.textContent = pricing.delivery.included ? 'Total livraison incluse' : 'Total hors livraison'; });
        var commune = document.querySelector('[name="deliveryRateId"]');
        if (commune) commune.required = pricing.delivery.included;
        document.querySelectorAll('[data-delivery-status]').forEach(function (node) { node.textContent = pricing.delivery.error || (pricing.delivery.included ? 'Livraison incluse pour ' + pricing.delivery.commune + ' : ' + formatPrice(pricing.delivery.fee) + '.' : 'Les frais de livraison ne sont pas inclus dans le total.'); });
    }

    function byId(id) {
        return products.find(function (product) {
            return product.id === id;
        });
    }

    function categoryLabel(id) {
        var category = categories.find(function (item) {
            return item.id === id;
        });
        return category ? category.label : id;
    }

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function digitsOnly(value) {
        return String(value || "").replace(/\D/g, "");
    }

    function readLocalValue(key) {
        try { return localStorage.getItem(key); } catch (error) { return null; }
    }

    function writeLocalValue(key, value) {
        try { localStorage.setItem(key, value); } catch (error) {}
    }

    function removeLocalValue(key) {
        try { localStorage.removeItem(key); } catch (error) {}
    }

    function safeLinkUrl(value) {
        var raw = String(value || "").trim();
        if (!raw || /[\u0000-\u0020\u007f\\]/.test(raw) || /^\/\//.test(raw)) return "";
        try {
            var parsed = new URL(raw, document.baseURI);
            var base = new URL(document.baseURI);
            if (parsed.username || parsed.password) return "";
            if (parsed.protocol !== "https:" && !(parsed.protocol === "http:" && parsed.origin === base.origin)) return "";
            return raw;
        } catch (error) { return ""; }
    }

    function safeImageUrl(value) {
        var raw = safeLinkUrl(value);
        if (!raw) return "";
        var parsed = new URL(raw, document.baseURI);
        var base = new URL(document.baseURI);
        var imageRoot = new URL("img/", base).pathname;
        return parsed.origin === base.origin && parsed.pathname.indexOf(imageRoot) === 0 &&
            /\.(?:png|jpe?g|webp|gif|svg|ico)$/i.test(parsed.pathname) && !parsed.search && !parsed.hash ? raw : "";
    }

    function whatsappUrl(phone, message) {
        var number = digitsOnly(phone || config.whatsappNumber || "+243849268413");
        var text = message || defaultWhatsappMessage;
        return "https://wa.me/" + number + "?text=" + encodeURIComponent(text);
    }

    function contactByRole(role) {
        var requested = String(role || "").toLowerCase();
        return siteContacts.find(function (contact) {
            return String(contact.role || "").toLowerCase() === requested;
        }) || siteContacts[0] || { phone: config.whatsappNumber || "+243849268413" };
    }

    function productAbsoluteUrl(product) {
        try {
            return new URL(productUrl(product), document.baseURI).href;
        } catch (error) {
            return productUrl(product);
        }
    }

    function productWhatsappMessage(product, intent) {
        return [
            "Bonjour E-Digit Shop,",
            intent || "Je souhaite commander ce produit.",
            "",
            "Produit: " + product.name,
            "Prix: " + formatPrice(product),
            "Categorie: " + categoryLabel(product.category),
            "Lien: " + productAbsoluteUrl(product)
        ].join("\n");
    }

    function productWhatsappUrl(product, intent, role) {
        return whatsappUrl(contactByRole(role || "Commandes").phone, productWhatsappMessage(product, intent));
    }

    function socialUrl(name) {
        return safeLinkUrl(socialLinks[name] && socialLinks[name].url) || "#";
    }

    function socialLabel(name) {
        return (socialLinks[name] && socialLinks[name].label) || name;
    }

    function socialChipsMarkup(extraClass) {
        return '<div class="bzz-social-links ' + escapeHtml(extraClass || "") + '">' +
            '<a class="bzz-social-link bzz-social-link--facebook" href="' + escapeHtml(socialUrl("facebook")) + '" target="_blank" rel="noopener"><i class="fa fa-facebook"></i><span>' + escapeHtml(socialLabel("facebook")) + '</span></a>' +
            '<a class="bzz-social-link bzz-social-link--instagram" href="' + escapeHtml(socialUrl("instagram")) + '" target="_blank" rel="noopener"><i class="fa fa-instagram"></i><span>' + escapeHtml(socialLabel("instagram")) + '</span></a>' +
        '</div>';
    }

    function whatsappContactsMarkup(extraClass) {
        return '<div class="bzz-whatsapp-contact-grid ' + escapeHtml(extraClass || "") + '">' + siteContacts.map(function (contact) {
            return '' +
                '<article class="bzz-whatsapp-contact-card">' +
                    '<div class="bzz-whatsapp-contact-icon"><i class="fa fa-whatsapp"></i></div>' +
                    '<div>' +
                        '<span>' + escapeHtml(contact.role) + '</span>' +
                        '<h3>' + escapeHtml(contact.name) + '</h3>' +
                        '<p>' + escapeHtml(contact.label || contact.phone) + '</p>' +
                    '</div>' +
                    '<a href="' + escapeHtml(whatsappUrl(contact.phone)) + '" target="_blank" rel="noopener">WhatsApp direct</a>' +
                '</article>';
        }).join("") + '</div>';
    }

    function insertSectionAfter(anchorSelector, sectionId, className) {
        var section = document.getElementById(sectionId);
        var anchor = document.querySelector(anchorSelector);

        if (!anchor) {
            return null;
        }

        if (!section) {
            section = document.createElement("section");
            section.id = sectionId;
            anchor.parentNode.insertBefore(section, anchor.nextSibling);
        }

        section.className = className;
        return section;
    }

    function customerField(customer, camelName, snakeName) {
        return String((customer && (customer[camelName] || customer[snakeName])) || "").trim();
    }

    function customerDisplayName(customer) {
        var firstName = customerField(customer, "firstName", "first_name");
        var lastName = customerField(customer, "lastName", "last_name");
        return (firstName + " " + lastName).trim() || firstName || lastName;
    }

    function loadConnectedCustomer() {
        if (accountCustomerCache) {
            return Promise.resolve(accountCustomerCache);
        }

        if (accountCustomerPromise) {
            return accountCustomerPromise;
        }

        if (!window.EDIGIT_API || !window.EDIGIT_API.account || typeof window.EDIGIT_API.account.me !== "function") {
            return Promise.reject(new Error("Compte client indisponible."));
        }

        accountCustomerPromise = window.EDIGIT_API.account.me().then(function (data) {
            accountCustomerCache = data && data.customer ? data.customer : null;
            return accountCustomerCache;
        }).catch(function (error) {
            accountCustomerPromise = null;
            throw error;
        });

        return accountCustomerPromise;
    }

    function applyHeaderGreeting(customer) {
        var name = customerDisplayName(customer);

        if (!name) {
            return;
        }

        document.querySelectorAll('.header__right__auth a[href="./account.php"], .offcanvas__auth a[href="./account.php"]').forEach(function (link) {
            var label = link.querySelector("[data-account-label]");

            if (label) {
                label.textContent = "Bonjour " + name.split(" ")[0];
            } else {
                link.textContent = "Bonjour " + name.split(" ")[0];
            }
            link.classList.add("bzz-account-greeting");
        });
    }

    function hydrateHeaderCustomer() {
        loadConnectedCustomer().then(applyHeaderGreeting).catch(function () {});
    }

    function setCheckoutValue(name, value) {
        var form = document.getElementById("bzz-checkout-form");
        var control;

        if (!form || !value) {
            return;
        }

        control = form.querySelector('[name="' + name + '"]');
        if (control) {
            control.value = value;
        }
    }

    function hydrateCheckoutCustomer() {
        var form = document.getElementById("bzz-checkout-form");

        if (!form) {
            return;
        }

        loadConnectedCustomer().then(function (customer) {
            var note = document.getElementById("bzz-checkout-account-note");
            var name = customerDisplayName(customer);

            if (!customer) {
                return;
            }

            setCheckoutValue("firstName", customerField(customer, "firstName", "first_name"));
            setCheckoutValue("lastName", customerField(customer, "lastName", "last_name"));
            setCheckoutValue("phone", customer.phone);
            setCheckoutValue("email", customer.email);
            setCheckoutValue("address1", customer.address1);
            setCheckoutValue("address2", customer.address2);
            setCheckoutValue("city", customer.city);
            setCheckoutValue("country", customer.country);
            saveCheckoutDraft(captureCheckoutValues());

            if (note && name) {
                note.hidden = false;
                note.textContent = "Bonjour " + name + ", tes informations client ont été ajoutées automatiquement.";
            }
        }).catch(function () {});
    }

    function setPageMeta(title, description) {
        if (document.querySelector('meta[name="edigit-server-seo"]')) {
            return;
        }
        var meta = document.querySelector('meta[name="description"]');
        var canonical = document.querySelector('link[rel="canonical"]');
        var url = window.location.origin + window.location.pathname;
        var page = currentPage();

        if (page === "product-details.php") {
            var productId = currentProductId();
            var product = byId(productId);
            var productSlug = product && product.name ? slugify(product.name) : productId;
            var prefix = window.location.pathname.indexOf("/produit/") !== -1
                ? window.location.pathname.split("/produit/")[0]
                : window.location.pathname.replace(/\/[^\/]*$/, "");
            if (productId) {
                url = window.location.origin + prefix + "/produit/" + encodeURIComponent(productSlug);
            }
        }

        document.title = title || storeTitle;
        if (meta) {
            meta.setAttribute("content", description || "E-Digit shop à Kinshasa : produits Bzzworld, formations, ebooks, consultations et commande accompagnée.");
        }
        if (canonical) {
            canonical.setAttribute("href", url);
        }
    }

    function pageMeta(page) {
        var meta = {
            "index.php": {
                title: "E-Digit Shop | Boutique en ligne, formations et produits bien-être en RDC",
                description: "Découvrez E-Digit Shop, votre boutique en ligne en RDC pour produits bien-être, formations digitales, eBooks, consultations et accompagnement business."
            },
            "shop.php": {
                title: "Boutique en ligne RDC | Produits bien-être E-Digit Shop",
                description: "Achetez en ligne en RDC des produits bien-être, packs, formations et eBooks avec E-Digit Shop : prix, BV, stock et commande WhatsApp."
            },
            "shop-cart.php": {
                title: "Panier | E-Digit shop",
                description: "Verifiez votre panier E-Digit shop avant de confirmer la commande."
            },
            "checkout.php": {
                title: "Commande | E-Digit shop",
                description: "Finalisez votre commande E-Digit shop et confirmez les details avec un conseiller."
            },
            "contact.php": {
                title: "Contact E-Digit Shop | Commandes, formations et consultations",
                description: "Contactez E-Digit Shop pour vos commandes, formations digitales, consultations, livres, eBooks et accompagnement business en RDC."
            },
            "consultation.php": {
                title: "Consultation & Formation | E-Digit shop",
                description: "Formations, livres, ebooks et consultations E-Digit : catalogue de formation, vente de supports numériques, orientation bien-être, produits Bzzworld et Cabinet Conseil E-Aide."
            },
            "a-propos.php": {
                title: "À propos de E-Digit Shop | Boutique en ligne et formations en RDC",
                description: "Découvrez E-Digit Shop, plateforme en ligne basée en RDC pour produits bien-être, formations digitales, livres, eBooks et consultations."
            },
            "formations.php": {
                title: "Formations digitales RDC | E-Digit Shop",
                description: "Formations E-Digit Shop en RDC : produits Bzzworld, vente en ligne, business réseau et communication digitale."
            },
            "consultations.php": {
                title: "Consultations et accompagnement | E-Digit Shop Kinshasa",
                description: "Prenez rendez-vous pour une orientation bien-être, produits Bzzworld, vie familiale ou conseil business avec E-Digit Shop."
            },
            "livres-ebooks.php": {
                title: "Livres et eBooks RDC | E-Digit Shop",
                description: "Découvrez les livres et eBooks E-Digit Shop pour vente en ligne, accompagnement Bzzworld et suivi business."
            },
            "annonces.php": {
                title: "Stage-formation métiers du numérique | Annonces E-Digit",
                description: "Découvrez les annonces E-Digit et candidatez au programme de stage-formation en création de contenu, montage vidéo, community management et voix off."
            },
            "livraison-retours.php": {
                title: "Livraison et retours | E-Digit Shop RDC",
                description: "Informations sur la livraison, la disponibilité, les retours et les validations de commande E-Digit Shop en RDC."
            },
            "account.php": {
                title: "Compte client | E-Digit shop",
                description: "Consultez votre profil, vos commandes et votre activité client E-Digit shop."
            },
            "login.php": {
                title: "Connexion | E-Digit shop",
                description: "Connectez-vous a votre compte client E-Digit shop."
            },
            "register.php": {
                title: "Inscription | E-Digit shop",
                description: "Creez votre compte client E-Digit shop pour suivre vos commandes."
            },
            "mentions-legales.php": {
                title: "Mentions legales | E-Digit shop",
                description: "Informations légales et coordonnées de l’éditeur du site E-Digit shop."
            },
            "confidentialite.php": {
                title: "Politique de confidentialite | E-Digit shop",
                description: "Données collectées, utilisation, conservation et droits des utilisateurs E-Digit shop."
            },
            "conditions-vente.php": {
                title: "Conditions de vente | E-Digit shop",
                description: "Conditions applicables aux produits, formations, ebooks et consultations E-Digit shop."
            }
        };

        return meta[page] || {
            title: storeTitle,
            description: "Boutique E-Digit shop pour commander les produits Bzzworld."
        };
    }

    function brandLogoMarkup(extraClass) {
        return '<a class="bzz-logo bzz-logo--image ' + escapeHtml(extraClass || "") + '" href="./" aria-label="E-Digit shop">' +
            '<img src="' + escapeHtml(brandLogo) + '" alt="" data-image-fallback>' +
            '<span class="bzz-logo-fallback" aria-hidden="true">E-Digit<small>shop</small></span>' +
        '</a>';
    }

    function marketOptionsMarkup(selectedId) {
        var selected = normalizeMarketId(selectedId || activeMarketId);

        return markets.map(function (market) {
            return '<option value="' + escapeHtml(market.id) + '"' + (market.id === selected ? " selected" : "") + '>' + escapeHtml(market.label) + '</option>';
        }).join("");
    }

    function marketSelectMarkup(extraClass, label, name) {
        var controlLabel = label || "Tarif";
        return '<label class="bzz-market-control ' + escapeHtml(extraClass || "") + '">' +
            '<span>' + escapeHtml(controlLabel) + '</span>' +
            '<select data-market-select aria-label="' + escapeHtml(controlLabel) + '" name="' + escapeHtml(name || "market") + '">' + marketOptionsMarkup(activeMarketId) + '</select>' +
        '</label>';
    }

    function syncMarketControls() {
        document.querySelectorAll("[data-market-select]").forEach(function (select) {
            select.value = activeMarketId;
        });
    }

    function activeCurrency() {
        var market = activeMarket();
        return market.currency || config.currency || "USD";
    }

    function priceForMarket(product, marketId) {
        var id = normalizeMarketId(marketId || activeMarketId);
        var price = product && product.prices ? toOptionalNumber(product.prices[id]) : null;

        if (price !== null) {
            return price;
        }

        if (id === "rdc" && product) {
            return toOptionalNumber(product.price);
        }

        return null;
    }

    function priceLabelForMarket(product, marketId) {
        var market = marketById(marketId || activeMarketId);
        return (product && product.priceLabel) || ("A confirmer pour " + market.label);
    }

    function formatPrice(productOrAmount, marketId) {
        var amount = typeof productOrAmount === "number" ? productOrAmount : priceForMarket(productOrAmount, marketId);
        var label = typeof productOrAmount === "object" ? priceLabelForMarket(productOrAmount, marketId) : "";

        if (amount === null || typeof amount === "undefined") {
            return label || "Sur devis";
        }

        return new Intl.NumberFormat("fr-FR", {
            style: "currency",
            currency: marketById(marketId || activeMarketId).currency || activeCurrency(),
            maximumFractionDigits: amount % 1 === 0 ? 0 : 2
        }).format(amount);
    }

    function formatBV(productOrAmount) {
        var amount = typeof productOrAmount === "number" ? productOrAmount : productOrAmount.bv;

        if (typeof amount !== "number") {
            return "";
        }

        return new Intl.NumberFormat("fr-FR", {
            maximumFractionDigits: 0
        }).format(amount) + " BV";
    }

    function productHighlights(product) {
        var dynamic = "Tarif " + activeMarket().label + ": " + formatPrice(product);
        var highlights = (product.highlights || []).filter(function (item) {
            var text = String(item || "").toLowerCase();
            return text.indexOf("prix d'achat") !== 0 && text.indexOf("tarif ") !== 0 && text.indexOf("tarifs disponibles") !== 0;
        });

        return [dynamic].concat(highlights);
    }

    function stockLabel(product) {
        if (!product) {
            return "A confirmer";
        }

        if (typeof product.quantity === "number") {
            if (product.quantity <= 0) {
                return "Rupture de stock";
            }

            if ((product.stock || "").toLowerCase() === "en stock") {
                return product.quantity + " en stock";
            }
        }

        return product.stock || "A confirmer";
    }

    function productImage(product, priority) {
        var source = safeImageUrl(product.image);
        if (!source) return '<span class="bzz-product-placeholder">' + escapeHtml(product.name) + '</span>';
        var knownImages = ["alpha-meta.jpg", "alphaspin-straw.jpg", "alphaspin-ultra.jpg", "alphavmax.jpg", "angel-moon.jpg", "cafe-zenbru.jpg", "dentifrice-ezeno.jpg", "diamond-force.jpg", "evador.jpg", "ismart-s3-pillow.jpg", "ismart-s3.jpg", "pack-diamond.jpg", "pack-platinum.jpg", "pack-silver.jpg", "savon-minoseed.jpg"];
        var filename = source.replace(/^\.\//, "").replace(/^img\/products\//, "");
        var responsive = "";
        if (/^(?:\.\/)?img\/products\//.test(source) && knownImages.indexOf(filename) !== -1) {
            var prefix = "img/products/optimized/" + filename.replace(/\.jpg$/, "");
            source = prefix + "-640.webp";
            responsive = ' srcset="' + prefix + '-320.webp 320w, ' + prefix + '-640.webp 640w, ' + prefix + '-960.webp 960w" sizes="(max-width: 575px) 90vw, (max-width: 991px) 45vw, 30vw"';
        }
        return '<img src="' + escapeHtml(source) + '"' + responsive + ' alt="' + escapeHtml(product.name) + ' disponible chez E-Digit Shop RDC" loading="' + (priority ? 'eager' : 'lazy') + '"' + (priority ? ' fetchpriority="high"' : '') + ' decoding="async" data-image-fallback><span class="bzz-product-placeholder bzz-image-fallback">' + escapeHtml(product.name) + '</span>';
    }

    function homeHeroImage(product, priority) {
        var cutouts = {
            "angel-moon": { name: "angel-moon", width: 1254, height: 1254 },
            "alphameta": { name: "alpha-meta", width: 1254, height: 1254 },
            "zenbru": { name: "cafe-zenbru", width: 1086, height: 1448 },
            "ezeno": { name: "dentifrice-ezeno", width: 1023, height: 1537 }
        };
        var cutout = cutouts[product.id];
        if (!cutout) return productImage(product, priority);
        var prefix = 'img/products/hero-cutouts/' + cutout.name;
        var responsive = priority
            ? ' srcset="' + prefix + '-480.webp 480w, ' + prefix + '-800.webp 800w" sizes="(max-width: 767px) 78vw, (max-width: 991px) 55vw, 480px"'
            : '';
        return '<img src="' + prefix + (priority ? '-480.webp' : '-160.webp') + '"' + responsive + ' width="' + cutout.width + '" height="' + cutout.height + '" alt="' + escapeHtml(product.name) + ' disponible chez E-Digit Shop RDC" loading="' + (priority ? 'eager' : 'lazy') + '"' + (priority ? ' fetchpriority="high"' : '') + ' decoding="async" data-image-fallback><span class="bzz-product-placeholder bzz-image-fallback">' + escapeHtml(product.name) + '</span>';
    }

    function productSourceUrl(product) {
        if (!product) {
            return "";
        }

        if (safeLinkUrl(product.sourceUrl)) {
            return safeLinkUrl(product.sourceUrl);
        }

        return "https://www.google.com/search?q=" + encodeURIComponent("Bzzworld " + (product.name || product.id || "produit"));
    }

    function getCart() {
        try {
            var stored = JSON.parse(readLocalValue(cartKey) || "[]");
            return (Array.isArray(stored) ? stored : []).filter(function (item) {
                return item && byId(item.id) && Number.isInteger(Number(item.quantity)) && Number(item.quantity) > 0;
            }).slice(0, 100).map(function (item) { return {id: item.id, quantity: Math.min(Number(item.quantity), 999)}; });
        } catch (error) {
            return [];
        }
    }

    function saveCart(cart) {
        writeLocalValue(cartKey, JSON.stringify(cart));
        renderCartCount();
    }

    function cartCount() {
        return getCart().reduce(function (sum, item) {
            return sum + item.quantity;
        }, 0);
    }

    function pricedSubtotal(cart) {
        return cart.reduce(function (sum, item) {
            var product = byId(item.id);
            var price = product ? priceForMarket(product) : null;
            return typeof price === "number" ? sum + price * item.quantity : sum;
        }, 0);
    }

    function bvSubtotal(cart) {
        return cart.reduce(function (sum, item) {
            var product = byId(item.id);
            return product && typeof product.bv === "number" ? sum + product.bv * item.quantity : sum;
        }, 0);
    }

    function hasQuoteItem(cart) {
        return cart.some(function (item) {
            var product = byId(item.id);
            return product && typeof priceForMarket(product) !== "number";
        });
    }

    function addToCart(id, quantity) {
        var product = byId(id);
        var cart = getCart();
        var existing = cart.find(function (item) {
            return item.id === id;
        });
        var amount = Math.max(parseInt(quantity, 10) || 1, 1);
        var maxQuantity = product && typeof product.quantity === "number" ? product.quantity : null;

        if (!product) {
            return;
        }

        if (maxQuantity !== null && maxQuantity <= 0) {
            showToast(product.name + " est en rupture de stock");
            return;
        }

        if (maxQuantity !== null) {
            amount = Math.min(amount, maxQuantity - (existing ? existing.quantity : 0));
            if (amount <= 0) {
                showToast("Stock disponible deja dans le panier");
                return;
            }
        }

        if (existing) {
            existing.quantity += amount;
        } else {
            cart.push({ id: id, quantity: amount });
        }

        saveCart(cart);
        showToast(product.name + " ajoute au panier");
        return true;
    }

    function updateQuantity(id, quantity) {
        var product = byId(id);
        var amount = Math.max(parseInt(quantity, 10) || 0, 0);
        if (product && typeof product.quantity === "number") {
            amount = Math.min(amount, product.quantity);
        }
        var cart = getCart().filter(function (item) {
            if (item.id !== id) {
                return true;
            }
            item.quantity = amount;
            return amount > 0;
        });

        saveCart(cart);
        renderCartPage();
        renderCheckoutPage();
    }

    function removeFromCart(id) {
        saveCart(getCart().filter(function (item) {
            return item.id !== id;
        }));
        renderCartPage();
        renderCheckoutPage();
    }

    function productCard(product, columnClass) {
        var label = product.badge ? '<div class="label new">' + escapeHtml(product.badge) + '</div>' : "";
        var price = formatPrice(product);
        var bv = formatBV(product);
        var stock = stockLabel(product);
        var orderUrl = "./checkout.php";
        var adviceUrl = productWhatsappUrl(product, "J'aimerais avoir un conseil avant de commander ce produit.", "Conseillère");

        return '' +
            '<div class="' + columnClass + ' mix ' + escapeHtml(product.category) + '">' +
                '<div class="product__item bzz-product-card">' +
                    '<a class="product__item__pic bzz-product-media" href="' + escapeHtml(productUrl(product)) + '">' +
                        '<div class="bzz-card-placeholder">' + productImage(product) + '</div>' +
                        label +
                        '<span class="bzz-product-quick">Voir le detail</span>' +
                    '</a>' +
                    '<div class="product__item__text">' +
                        '<div class="bzz-product-meta"><span>' + escapeHtml(categoryLabel(product.category)) + '</span>' + (bv ? '<span>' + escapeHtml(bv) + '</span>' : '') + '</div>' +
                        '<h6><a href="' + escapeHtml(productUrl(product)) + '">' + escapeHtml(product.name) + '</a></h6>' +
                        '<p class="bzz-product-short">' + escapeHtml(product.short) + '</p>' +
                        '<p class="bzz-product-stock">' + escapeHtml(stock) + '</p>' +
                        '<div class="bzz-product-bottom">' +
                            '<div class="product__price">' + escapeHtml(price) + '</div>' +
                            '<div class="bzz-card-actions-mini">' +
                                '<button type="button" class="bzz-card-cart" data-add-to-cart="' + escapeHtml(product.id) + '" aria-label="Ajouter ' + escapeHtml(product.name) + ' au panier"><span class="icon_bag_alt"></span></button>' +
                                '<button type="button" class="bzz-card-cart bzz-card-favorite" data-add-favorite="' + escapeHtml(product.id) + '" aria-label="Ajouter ' + escapeHtml(product.name) + ' aux favoris"><span class="icon_heart_alt"></span></button>' +
                            '</div>' +
                        '</div>' +
                        '<div class="bzz-product-actions">' +
                            '<a class="bzz-product-action bzz-product-action--whatsapp" href="' + escapeHtml(orderUrl) + '" data-order-product="' + escapeHtml(product.id) + '"><i class="fa fa-whatsapp"></i>Commander</a>' +
                            '<button type="button" class="bzz-product-action bzz-product-action--cart" data-add-to-cart="' + escapeHtml(product.id) + '"><span class="icon_bag_alt"></span>Panier</button>' +
                            '<a class="bzz-product-action bzz-product-action--advice" href="' + escapeHtml(adviceUrl) + '" target="_blank" rel="noopener"><i class="fa fa-comments-o"></i>Conseil</a>' +
                            '<a class="bzz-product-action bzz-product-action--detail" href="' + escapeHtml(productUrl(product)) + '">Voir detail</a>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function renderHeader() {
        var page = currentPage();
        var isHome = page === "index.php" || page === "main.php";
        var isShop = ["shop.php", "product-details.php", "shop-cart.php", "checkout.php"].indexOf(page) !== -1;
        var isConsultation = ["consultation.php", "formations.php", "consultations.php", "livres-ebooks.php"].indexOf(page) !== -1;
        var isAnnouncement = page === "annonces.php";
        var isAbout = page === "a-propos.php";
        var menu = '' +
            '<li class="' + (isHome ? "active" : "") + '"><a href="./">Accueil</a></li>' +
            '<li class="bzz-shop-menu ' + (isShop ? "active" : "") + '">' +
                '<a href="./boutique">Boutique <i class="fa fa-angle-down" aria-hidden="true"></i></a>' +
                '<ul class="dropdown">' +
                    '<li><a href="./boutique">Tous les produits</a></li>' +
                    '<li><a href="./categorie/nutrition">Nutrition</a></li>' +
                    '<li><a href="./categorie/beauty">Beauty</a></li>' +
                    '<li><a href="./categorie/living">Living</a></li>' +
                    '<li><a href="./categorie/packs">Packs</a></li>' +
                '</ul>' +
            '</li>' +
            '<li class="' + (isConsultation ? "active" : "") + '"><a href="./consultation">Formation &amp; Consultation</a></li>' +
            '<li class="bzz-menu-announcement ' + (isAnnouncement ? "active" : "") + '"><a href="./annonces">Annonces</a></li>' +
            '<li class="' + (isAbout ? "active" : "") + '"><a href="./a-propos">À propos</a></li>' +
            '<li class="' + (page === "contact.php" ? "active" : "") + '"><a href="./contact">Contact</a></li>';

        var meta = pageMeta(page);
        setPageMeta(meta.title, meta.description);
        document.body.classList.add("bzz-storefront");

        document.querySelectorAll(".header").forEach(function (header) {
            var columns = header.querySelectorAll(".container-fluid > .row > div");

            header.classList.add("bzz-header");

            if (columns.length >= 3) {
                columns[0].className = "col-xl-2 col-lg-2";
                columns[1].className = "col-xl-6 col-lg-6";
                columns[2].className = "col-xl-4 col-lg-4";
            }
        });

        document.querySelectorAll(".header__logo, .offcanvas__logo").forEach(function (logo) {
            logo.innerHTML = brandLogoMarkup("");
        });

        document.querySelectorAll(".header__menu > ul").forEach(function (list) {
            list.innerHTML = menu;
        });

        document.querySelectorAll(".offcanvas__auth").forEach(function (auth) {
            auth.innerHTML = '' +
                '<div class="bzz-offcanvas-links">' +
                    '<a href="./account.php"><i class="fa fa-user-o" aria-hidden="true"></i><span data-account-label>Compte</span></a>' +
                    '<a href="./shop-cart.php"><i class="icon_bag_alt" aria-hidden="true"></i><span>Panier</span><b class="tip">0</b></a>' +
                '</div>' +
                marketSelectMarkup("bzz-market-control--offcanvas", "Pays / tarif") +
                '<a class="bzz-offcanvas-appointment" href="./consultation#prendre-rendez-vous">Prendre rendez-vous</a>';
        });

        document.querySelectorAll(".header__right__auth").forEach(function (auth) {
            auth.innerHTML = '' +
                marketSelectMarkup("bzz-market-control--header", "Tarif") +
                '<a class="bzz-header-action bzz-header-account" href="./account.php" aria-label="Compte client">' +
                    '<i class="fa fa-user-o" aria-hidden="true"></i><span data-account-label>Compte</span>' +
                '</a>' +
                '<a class="bzz-header-action bzz-header-cart" href="./shop-cart.php" aria-label="Panier">' +
                    '<i class="icon_bag_alt" aria-hidden="true"></i><span>Panier</span><b class="tip">0</b>' +
                '</a>' +
                '<a class="bzz-header-appointment" href="./consultation#prendre-rendez-vous">Prendre rendez-vous</a>';
        });

        document.querySelectorAll(".header__right__widget").forEach(function (widget) {
            widget.innerHTML = "";
        });

        document.querySelectorAll(".offcanvas__widget").forEach(function (widget) {
            widget.innerHTML = '' +
                '<li><span class="icon_search search-switch" aria-label="Rechercher"></span></li>' +
                '<li><a href="./shop-cart.php" aria-label="Panier"><span class="icon_bag_alt"></span><div class="tip">0</div></a></li>';
        });

        document.querySelectorAll(".icon_heart_alt").forEach(function (icon) {
            var link = icon.closest("a");
            var tip = link ? link.querySelector(".tip") : null;

            if (link) {
                link.setAttribute("href", "./boutique");
            }

            if (tip) {
                tip.textContent = "0";
            }
        });

        renderCartCount();
        hydrateHeaderCustomer();
    }

    function renderFooter() {
        var footer = document.querySelector(".footer");
        var email = config.orderEmail || "centreeaide@gmail.com";
        var orderContact = contactByRole("Commandes");
        var whatsappHref = whatsappUrl(orderContact.phone);
        var footerContacts = siteContacts.map(function (contact) {
            return '<li><i class="fa fa-whatsapp"></i><a href="' + escapeHtml(whatsappUrl(contact.phone)) + '" target="_blank" rel="noopener">' + escapeHtml(contact.role + " - " + (contact.label || contact.phone)) + '</a></li>';
        }).join("");

        if (!footer) {
            return;
        }

        footer.classList.add("bzz-footer");
        footer.innerHTML = '' +
            '<div class="container">' +
                '<div class="bzz-footer-main">' +
                    '<div class="row">' +
                        '<div class="col-lg-4 col-md-6">' +
                            '<div class="bzz-footer-brand">' +
                                brandLogoMarkup("bzz-footer-logo") +
                                '<p>E-Digit Shop accompagne vos achats en ligne en RDC : produits bien-être, formations, eBooks, consultations, livraison et suivi WhatsApp avant, pendant et après la commande.</p>' +
                                '<ul class="bzz-footer-contact">' +
                                    '<li><i class="fa fa-map-marker"></i><span>Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français, Kinshasa, RDC</span></li>' +
                                    '<li><i class="fa fa-whatsapp"></i><a href="' + escapeHtml(whatsappHref) + '" target="_blank" rel="noopener">' + escapeHtml(orderContact.label || orderContact.phone) + '</a></li>' +
                                    '<li><i class="fa fa-envelope-o"></i><a href="mailto:' + escapeHtml(email) + '">' + escapeHtml(email) + '</a></li>' +
                                '</ul>' +
                            '</div>' +
                        '</div>' +
                        '<div class="col-lg-2 col-md-6">' +
                            '<div class="bzz-footer-column">' +
                                '<h6>Boutique</h6>' +
                                '<ul class="bzz-footer-links">' +
                                    '<li><a href="./boutique">Tous les produits</a></li>' +
                                    '<li><a href="./categorie/nutrition">Nutrition</a></li>' +
                                    '<li><a href="./categorie/beauty">Beauty</a></li>' +
                                    '<li><a href="./categorie/living">Living</a></li>' +
                                    '<li><a href="./livres-ebooks">Livres & eBooks</a></li>' +
                                '</ul>' +
                            '</div>' +
                        '</div>' +
                        '<div class="col-lg-2 col-md-6">' +
                            '<div class="bzz-footer-column">' +
                                '<h6>Service</h6>' +
                                '<ul class="bzz-footer-links">' +
                                    '<li><a href="./shop-cart.php">Panier</a></li>' +
                                    '<li><a href="./checkout.php">Commande</a></li>' +
                                    '<li><a href="./account.php">Espace client</a></li>' +
                                    '<li><a href="./annonces">Annonces & recrutements</a></li>' +
                                    '<li><a href="./formations">Formations</a></li>' +
                                    '<li><a href="./consultations">Consultations</a></li>' +
                                    '<li><a href="./contact">Contact</a></li>' +
                                '</ul>' +
                            '</div>' +
                        '</div>' +
                        '<div class="col-lg-2 col-md-6">' +
                            '<div class="bzz-footer-column">' +
                                '<h6>Informations</h6>' +
                                '<ul class="bzz-footer-links">' +
                                    '<li><a href="./mentions-legales">Mentions legales</a></li>' +
                                    '<li><a href="./confidentialite">Politique de confidentialite</a></li>' +
                                    '<li><a href="./cookies">Cookies et stockage local</a></li>' +
                                    '<li><a href="./conditions-vente">Conditions de vente</a></li>' +
                                    '<li><a href="./conditions-utilisation">Conditions d’utilisation</a></li>' +
                                    '<li><a href="./a-propos">À propos</a></li>' +
                                    '<li><a href="./livraison-retours">Livraison & retours</a></li>' +
                                '</ul>' +
                            '</div>' +
                        '</div>' +
                        '<div class="col-lg-2 col-md-6">' +
                            '<div class="bzz-footer-column">' +
                                '<h6>Contacts & réseaux</h6>' +
                                '<ul class="bzz-footer-contact bzz-footer-contact--compact">' + footerContacts + '</ul>' +
                                socialChipsMarkup("bzz-footer-social-links") +
                                '<a class="bzz-footer-cta" href="./checkout.php">Commander sur WhatsApp</a>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="bzz-footer-bottom">' +
                    '<p>Copyright &copy; ' + new Date().getFullYear() + ' E-Digit Shop. Tous droits réservés.</p>' +
                    '<p>Kinshasa - RDC | WhatsApp ' + escapeHtml(orderContact.label || orderContact.phone) + ' | ' + escapeHtml(email) + '</p>' +
                '</div>' +
            '</div>';
    }

    function renderBreadcrumbs() {
        if (document.querySelector('meta[name="edigit-server-seo"]')) {
            return;
        }
        var links = document.querySelector(".breadcrumb__links");
        var page = currentPage();
        var labels = {
            "shop.php": "Boutique",
            "product-details.php": "Produit",
            "shop-cart.php": "Panier",
            "checkout.php": "Commande",
            "contact.php": "Contact",
            "consultation.php": "Consultation & Formation",
            "annonces.php": "Annonces",
            "mentions-legales.php": "Mentions legales",
            "confidentialite.php": "Politique de confidentialite",
            "a-propos.php": "À propos",
            "conditions-vente.php": "Conditions de vente",
            "blog.php": "Actualites",
            "blog-details.php": "Detail"
        };
        var product = page === "product-details.php" ? byId(currentProductId() || "alphameta") : null;

        if (!links) {
            return;
        }

        links.innerHTML = '<a href="./"><i class="fa fa-home"></i> Accueil</a><span>' + escapeHtml(product ? product.name : labels[page] || "Boutique") + '</span>';
    }

    function renderContactPage() {
        var contact = document.querySelector(".contact .container");
        var email = config.orderEmail || "centreeaide@gmail.com";
        var orderContact = contactByRole("Commandes");
        var whatsappHref = whatsappUrl(orderContact.phone);

        if (!contact) {
            return;
        }

        contact.innerHTML = '' +
            '<div class="row align-items-stretch">' +
                '<div class="col-lg-5">' +
                    '<div class="bzz-contact-panel">' +
                        '<span class="bzz-kicker">Contact E-digit shop</span>' +
                        '<h1>Parlez-nous de votre commande.</h1>' +
                        '<p>Notre équipe vous accompagne avant, pendant et après votre commande.</p>' +
                        '<ul class="bzz-contact-list">' +
                            '<li><i class="fa fa-map-marker"></i><div><strong>Adresse</strong><span>Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français, Kinshasa, RDC</span></div></li>' +
                            '<li><i class="fa fa-whatsapp"></i><div><strong>WhatsApp commandes</strong><a href="' + escapeHtml(whatsappHref) + '" target="_blank" rel="noopener">' + escapeHtml(orderContact.label || orderContact.phone) + '</a></div></li>' +
                            '<li><i class="fa fa-envelope-o"></i><div><strong>Email</strong><a href="mailto:' + escapeHtml(email) + '">' + escapeHtml(email) + '</a></div></li>' +
                            '<li><i class="fa fa-clock-o"></i><div><strong>Disponibilité</strong><span>Réponse selon disponibilité. Contactez-nous par WhatsApp ou par email.</span></div></li>' +
                        '</ul>' +
                        whatsappContactsMarkup("bzz-contact-whatsapp-list") +
                        '<h3 class="bzz-follow-title">Suivez-nous</h3>' +
                        socialChipsMarkup("bzz-contact-social") +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-7">' +
                    '<div class="bzz-contact-form-card">' +
                        '<h3>Envoyer une demande</h3>' +
                        '<form id="bzz-contact-form" action="./contact">' +
                            '<div class="row">' +
                                '<div class="col-md-6"><label class="sr-only" for="contact-name">Votre nom</label><input id="contact-name" name="name" type="text" placeholder="Votre nom" required></div>' +
                                '<div class="col-md-6"><label class="sr-only" for="contact-phone">Telephone</label><input id="contact-phone" name="phone" type="text" placeholder="Telephone" required></div>' +
                                '<div class="col-md-12"><label class="sr-only" for="contact-subject">Produit ou sujet</label><input id="contact-subject" name="subject" type="text" placeholder="Produit ou sujet"></div>' +
                                '<div class="col-md-12"><label class="sr-only" for="contact-message">Message</label><textarea id="contact-message" name="message" placeholder="Message"></textarea></div>' +
                                '<div class="col-md-12"><label class="bzz-legal-consent" for="contact-legal"><input id="contact-legal" name="legalAccepted" type="checkbox" value="1" required><span>J accepte la <a href="./confidentialite" target="_blank">politique de confidentialite</a>. Le message sera ouvert dans WhatsApp.</span></label></div>' +
                                '<div class="col-md-12"><button type="submit" class="site-btn">Envoyer sur WhatsApp</button></div>' +
                            '</div>' +
                        '</form>' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-12">' +
                    '<div class="bzz-contact-map">' +
                        '<div class="bzz-contact-map-info">' +
                            '<span class="bzz-kicker">Nous trouver</span>' +
                            '<h2>À la Gombe, Kinshasa</h2>' +
                            '<p>Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français, Kinshasa, RDC.</p>' +
                            '<a href="https://www.google.com/maps/search/?api=1&amp;query=Avenue%20de%20la%20Gombe%20N%C2%B003%20bis%2C%20Commune%20de%20la%20Gombe%2C%20Kinshasa%2C%20RDC" target="_blank" rel="noopener noreferrer">Voir l’adresse sur la carte <span aria-hidden="true">↗</span></a>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function renderCartCount() {
        var count = cartCount();

        document.querySelectorAll(".icon_bag_alt").forEach(function (icon) {
            var link = icon.closest("a");
            var tip = link ? link.querySelector(".tip") : null;

            if (link) {
                link.setAttribute("href", "./shop-cart.php");
            }

            if (tip) {
                tip.textContent = count;
            }
        });
    }

    function homeHeroProducts() {
        var preferredIds = ["angel-moon", "alphameta", "zenbru", "ezeno", "alphavmax"];
        var preferred = preferredIds.map(byId).filter(Boolean);
        var others = products.filter(function (product) {
            return preferredIds.indexOf(product.id) === -1;
        });
        return preferred.concat(others).slice(0, 4);
    }

    function syncHomeHeroTimer(count) {
        if (homeHeroTimer) {
            window.clearInterval(homeHeroTimer);
            homeHeroTimer = null;
        }
        if (count < 2 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
        homeHeroTimer = window.setInterval(function () {
            var row = document.querySelector(".home-hero .bzz-hero-grid");
            if (document.hidden || Date.now() < homeHeroPauseUntil || !row || row.matches(":hover, :focus-within")) return;
            moveHomeHero(1);
        }, 4800);
    }

    function moveHomeHero(direction, absoluteIndex) {
        var featured = homeHeroProducts();
        var row = document.querySelector(".home-hero .bzz-hero-grid");
        if (!row || featured.length < 2 || homeHeroTransitionTimer) return;
        var nextIndex = typeof absoluteIndex === "number"
            ? absoluteIndex : (homeHeroIndex + direction + featured.length) % featured.length;
        if (nextIndex === homeHeroIndex) return;
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            homeHeroIndex = nextIndex;
            renderHomeCategories();
            return;
        }
        row.classList.add("ed-hero-leaving");
        homeHeroTransitionTimer = window.setTimeout(function () {
            homeHeroIndex = nextIndex;
            renderHomeCategories();
            row.classList.remove("ed-hero-leaving");
            row.classList.add("ed-hero-entering");
            window.setTimeout(function () { row.classList.remove("ed-hero-entering"); }, 760);
            homeHeroTransitionTimer = null;
        }, 330);
    }

    function renderHomeCategories() {
        var row = document.querySelector(".home-hero .container-fluid > .row");
        var featured = homeHeroProducts();
        var page = currentPage();
        if (!row || (page !== "index.php" && page !== "main.php")) return;
        if (!featured.length) {
            syncHomeHeroTimer(0);
            return;
        }

        homeHeroIndex = homeHeroIndex % featured.length;
        var heroProduct = featured[homeHeroIndex];
        var isAvailable = heroProduct.quantity === null || heroProduct.quantity > 0;
        var market = activeMarket();

        row.classList.add("bzz-hero-grid");
        row.innerHTML = '' +
            '<div class="col-lg-5">' +
                '<div class="bzz-hero-copy">' +
                    '<span class="ed-hero-eyebrow">' + escapeHtml(categoryLabel(heroProduct.category)) + ' · E-Digit Shop</span>' +
                    '<h2>' + escapeHtml(heroProduct.name) + '</h2>' +
                    '<div class="ed-hero-price">' + escapeHtml(formatPrice(heroProduct)) + '</div>' +
                    '<p class="ed-hero-description">' + escapeHtml(heroProduct.short || heroProduct.description || "Découvrez ce produit dans notre boutique.") + '</p>' +
                    '<div class="ed-hero-purchase">' +
                        '<div class="ed-hero-qty" aria-label="Quantité souhaitée">' +
                            '<button type="button" data-detail-dec aria-label="Réduire la quantité"' + (isAvailable ? '' : ' disabled') + '>−</button>' +
                            '<input id="bzz-detail-qty" type="number" min="1"' + (typeof heroProduct.quantity === "number" ? ' max="' + heroProduct.quantity + '"' : '') + ' value="1" aria-label="Quantité"' + (isAvailable ? '' : ' disabled') + '>' +
                            '<button type="button" data-detail-inc aria-label="Augmenter la quantité"' + (isAvailable ? '' : ' disabled') + '>+</button>' +
                        '</div>' +
                        '<button type="button" class="ed-hero-add" data-add-to-cart="' + escapeHtml(heroProduct.id) + '" data-quantity-input="#bzz-detail-qty"' + (isAvailable ? '' : ' disabled') + '><span class="icon_bag_alt" aria-hidden="true"></span>' + (isAvailable ? 'Ajouter au panier' : 'Indisponible') + '</button>' +
                    '</div>' +
                    '<a class="ed-hero-details" href="' + escapeHtml(productUrl(heroProduct)) + '">Voir la fiche produit <span aria-hidden="true">↗</span></a>' +
                    '<div class="ed-hero-navigation">' +
                        '<span class="ed-hero-counter">' + String(homeHeroIndex + 1).padStart(2, "0") + ' / ' + String(featured.length).padStart(2, "0") + '</span>' +
                        '<button type="button" data-hero-direction="-1" aria-label="Produit précédent">Précédent</button>' +
                        '<span aria-hidden="true">/</span>' +
                        '<button type="button" data-hero-direction="1" aria-label="Produit suivant">Suivant</button>' +
                    '</div>' +
                    '<p class="ed-hero-market">Tarif ' + escapeHtml(market.label) + (formatBV(heroProduct) ? ' · ' + escapeHtml(formatBV(heroProduct)) : '') + '</p>' +
                '</div>' +
            '</div>' +
            '<div class="col-lg-7">' +
                '<div class="bzz-hero-stage">' +
                    '<span class="ed-hero-disc" aria-hidden="true"></span>' +
                    '<span class="ed-hero-orbit" aria-hidden="true"></span>' +
                    '<a class="ed-hero-main" href="' + escapeHtml(productUrl(heroProduct)) + '" aria-label="Voir ' + escapeHtml(heroProduct.name) + '">' + homeHeroImage(heroProduct, true) + '</a>' +
                    '<div class="ed-hero-orbit-items" aria-label="Choisir un produit">' + featured.map(function (product, index) {
                        return '<button type="button" class="ed-hero-orbit-item' + (index === homeHeroIndex ? ' is-active' : '') + '" data-hero-index="' + index + '" aria-label="Afficher ' + escapeHtml(product.name) + '" aria-pressed="' + (index === homeHeroIndex ? 'true' : 'false') + '">' + homeHeroImage(product) + '</button>';
                    }).join("") + '</div>' +
                    '<span class="ed-hero-float ed-hero-float--one" aria-hidden="true">✦</span>' +
                    '<span class="ed-hero-float ed-hero-float--two" aria-hidden="true">✦</span>' +
                '</div>' +
            '</div>';
        syncHomeHeroTimer(featured.length);
    }

    function renderHomeEditorial() {
        var visual = document.querySelector(".home-editorial__visual");
        var featured = homeHeroProducts();
        var product = featured[1] || featured[0];
        if (!visual || !product) return;
        visual.innerHTML = '<a href="' + escapeHtml(productUrl(product)) + '" aria-label="Voir ' + escapeHtml(product.name) + '">' + productImage(product) + '</a>';
    }

    function renderHomeProducts() {
        var controls = document.querySelector(".filter__controls");
        var gallery = document.querySelector(".property__gallery");
        var categoryExists;
        var visibleProducts;

        if (!controls || !gallery) {
            return;
        }

        document.querySelectorAll(".product").forEach(function (section) {
            section.classList.add("bzz-product-section");
        });

        categoryExists = homeProductCategory === "all" || categories.some(function (category) {
            return category.id === homeProductCategory;
        });
        if (!categoryExists) {
            homeProductCategory = "all";
        }

        visibleProducts = homeProductCategory === "all" ? products.slice(0, 4) : products.filter(function (product) {
            return product.category === homeProductCategory;
        }).slice(0, 4);

        controls.innerHTML = '<li class="' + (homeProductCategory === "all" ? 'active' : '') + '" role="button" tabindex="0" aria-pressed="' + (homeProductCategory === "all" ? 'true' : 'false') + '" data-home-product-category="all">Tout voir</li>' + categories.map(function (category) {
            var isActive = category.id === homeProductCategory;
            return '<li class="' + (isActive ? 'active' : '') + '" role="button" tabindex="0" aria-pressed="' + (isActive ? 'true' : 'false') + '" data-home-product-category="' + escapeHtml(category.id) + '">' + escapeHtml(category.label) + '</li>';
        }).join("");

        gallery.setAttribute("aria-live", "polite");
        gallery.innerHTML = visibleProducts.map(function (product) {
            return productCard(product, "col-lg-3 col-md-4 col-sm-6");
        }).join("") || '<div class="col-12"><div class="bzz-empty">Aucun produit disponible dans cette catégorie pour le moment.</div></div>';

        var title = document.querySelector(".product .section-title h4");
        if (title) {
            title.textContent = "Sélection signature";
            if (!title.parentNode.querySelector(".bzz-section-subtitle")) {
                title.insertAdjacentHTML("afterend", '<p class="bzz-section-subtitle">Les produits les plus consultés, avec prix et volume BV visibles dès la carte.</p>');
            }
        }
    }

    function setHomeProductCategory(category) {
        homeProductCategory = category || "all";
        renderHomeProducts();
    }

    function renderEbooksPage() {
        var grid = document.getElementById("bzz-ebook-grid");
        var count = document.getElementById("bzz-ebook-count");
        var ebooks;

        if (!grid || grid.hasAttribute("data-server-ebooks")) {
            return;
        }

        ebooks = products.filter(function (product) {
            return product.category === "ebooks";
        });

        if (count) {
            count.textContent = ebooks.length + " ebook" + (ebooks.length > 1 ? "s" : "") + " disponible" + (ebooks.length > 1 ? "s" : "") + " · 5 USD l’unité";
        }

        grid.innerHTML = ebooks.length ? ebooks.map(function (product) {
            return productCard(product, "col-lg-4 col-md-6 col-sm-12");
        }).join("") : '<div class="col-12"><div class="bzz-empty">Le catalogue des ebooks est temporairement indisponible.</div></div>';
    }

    function renderOtherProductsSection() {
        var section = insertSectionAfter("section.product", "bzz-other-products", "bzz-other-products spad");
        var otherProducts = products.slice(8, 14);

        if (!section || currentPage() !== "index.php") {
            return;
        }

        if (!otherProducts.length) {
            otherProducts = products.slice(0, 6);
        }

        section.innerHTML = '' +
            '<div class="container">' +
                '<div class="bzz-section-heading bzz-section-heading--center">' +
                    '<span>Catalogue E-Digit</span>' +
                    '<h2>Autres produits disponibles</h2>' +
                    '<p>Découvrez aussi nos autres produits, services, formations et solutions digitales disponibles chez E-Digit Shop.</p>' +
                '</div>' +
                '<div class="row bzz-other-products-grid">' +
                    otherProducts.map(function (product) {
                        return productCard(product, "col-lg-4 col-md-6 col-sm-12");
                    }).join("") +
                '</div>' +
            '</div>';
    }

    function renderQuickWhatsappSection() {
        var section = insertSectionAfter("#bzz-other-products", "bzz-quick-whatsapp", "bzz-quick-whatsapp spad");

        if (!section || currentPage() !== "index.php") {
            return;
        }

        section.innerHTML = '' +
            '<div class="container">' +
                '<div class="bzz-section-heading">' +
                    '<span>Assistance directe</span>' +
                    '<h2>Contact WhatsApp rapide</h2>' +
                    '<p>Choisissez le bon interlocuteur pour commander, suivre une livraison ou demander un conseil.</p>' +
                '</div>' +
                whatsappContactsMarkup("") +
            '</div>';
    }

    function testimonialAvatar(item) {
        var name = String(item.name || "ED").replace(/[^A-Za-z]/g, "");
        return String(item.avatar || name.slice(0, 2) || "ED").toUpperCase();
    }

    function testimonialStars(rating) {
        var value = Math.max(1, Math.min(5, parseInt(rating, 10) || 5));
        var output = "";
        for (var index = 1; index <= 5; index += 1) {
            output += '<i class="fa ' + (index <= value ? 'fa-star' : 'fa-star-o') + '"></i>';
        }
        return output;
    }

    function currentTestimonials() {
        return publicTestimonials.filter(function (item) {
            return item && item.approved === true && item.hasPublicationConsent === true;
        });
    }

    function testimonialCard(item, index) {
        return '' +
            '<article class="bzz-testimonial-card" data-testimonial-slide="' + index + '">' +
                '<div class="bzz-testimonial-top">' +
                    '<span class="bzz-testimonial-avatar">' + escapeHtml(testimonialAvatar(item)) + '</span>' +
                    '<div><h3>' + escapeHtml(item.name || "Client E-Digit") + '</h3><p>' + escapeHtml(item.city || "RDC") + '</p></div>' +
                '</div>' +
                '<div class="bzz-testimonial-stars" aria-label="Note ' + escapeHtml(item.rating || 5) + ' sur 5">' + testimonialStars(item.rating) + '</div>' +
                '<p class="bzz-testimonial-message">"' + escapeHtml(item.message || "") + '"</p>' +
            '</article>';
    }

    function initTestimonialCarousel() {
        var carousel = document.querySelector("[data-testimonial-carousel]");
        var track = carousel ? carousel.querySelector("[data-testimonial-track]") : null;
        var slides = track ? Array.prototype.slice.call(track.querySelectorAll("[data-testimonial-slide]")) : [];
        var dots = carousel ? Array.prototype.slice.call(carousel.querySelectorAll("[data-testimonial-dot]")) : [];
        var current = 0;

        window.clearInterval(testimonialCarouselTimer);
        testimonialCarouselTimer = null;

        if (!carousel || !track || !slides.length) {
            return;
        }

        function goTo(index) {
            current = (index + slides.length) % slides.length;
            track.style.transform = "translateX(-" + (current * 100) + "%)";
            dots.forEach(function (dot, dotIndex) {
                dot.classList.toggle("active", dotIndex === current);
            });
        }

        carousel.querySelectorAll("[data-testimonial-prev]").forEach(function (button) {
            button.addEventListener("click", function () {
                goTo(current - 1);
            });
        });

        carousel.querySelectorAll("[data-testimonial-next]").forEach(function (button) {
            button.addEventListener("click", function () {
                goTo(current + 1);
            });
        });

        dots.forEach(function (dot) {
            dot.addEventListener("click", function () {
                goTo(parseInt(dot.getAttribute("data-testimonial-dot"), 10) || 0);
            });
        });

        if (slides.length > 1) {
            testimonialCarouselTimer = window.setInterval(function () {
                goTo(current + 1);
            }, 5200);
        }

        goTo(0);
    }

    function renderTestimonialsSection() {
        var section = insertSectionAfter("section.product", "bzz-testimonials", "bzz-testimonials spad ed-home-reviews-section");
        var items = currentTestimonials().slice(0, 12);
        var wasOpen = section && section.querySelector(".ed-home-reviews[open]");

        if (!section || currentPage() !== "index.php") {
            return;
        }

        section.innerHTML = '' +
            '<div class="container">' +
                '<div class="bzz-section-heading bzz-section-heading--center">' +
                    '<span>Confiance client</span>' +
                    '<h2>Vos témoignages</h2>' +
                    '<p>Partagez votre expérience avec E-Digit Shop. Les témoignages sont publiés après validation et avec votre accord.</p>' +
                '</div>' +
                '<div class="bzz-testimonial-layout">' +
                    '<div class="bzz-testimonial-carousel" data-testimonial-carousel>' +
                        '<div class="bzz-testimonial-viewport">' +
                            '<div class="bzz-testimonial-track" data-testimonial-track>' +
                                (items.length ? items.map(testimonialCard).join("") : '<p class="bzz-empty">Aucun témoignage publié pour le moment.</p>') +
                            '</div>' +
                        '</div>' +
                        '<div class="bzz-testimonial-controls">' +
                            '<button type="button" data-testimonial-prev aria-label="Témoignage précédent"><i class="fa fa-angle-left"></i></button>' +
                            '<div class="bzz-testimonial-dots">' + items.map(function (_item, index) { return '<button type="button" data-testimonial-dot="' + index + '" aria-label="Témoignage ' + (index + 1) + '"></button>'; }).join("") + '</div>' +
                            '<button type="button" data-testimonial-next aria-label="Témoignage suivant"><i class="fa fa-angle-right"></i></button>' +
                        '</div>' +
                    '</div>' +
                    '<form id="bzz-testimonial-form" class="bzz-testimonial-form">' +
                        '<h3>Laisser un témoignage</h3>' +
                        '<input name="website" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">' +
                        '<label for="testimonial-name">Nom ou pseudonyme</label>' +
                        '<input id="testimonial-name" name="name" type="text" maxlength="120" placeholder="Nom ou pseudonyme à afficher" required>' +
                        '<label for="testimonial-city">Ville</label>' +
                        '<input id="testimonial-city" name="city" type="text" maxlength="120" placeholder="Kinshasa, Goma, Lubumbashi...">' +
                        '<label for="testimonial-rating">Note</label>' +
                        '<select id="testimonial-rating" name="rating">' +
                            '<option value="5">5 etoiles</option>' +
                            '<option value="4">4 etoiles</option>' +
                            '<option value="3">3 etoiles</option>' +
                            '<option value="2">2 etoiles</option>' +
                            '<option value="1">1 etoile</option>' +
                        '</select>' +
                        '<label for="testimonial-message">Votre message</label>' +
                        '<textarea id="testimonial-message" name="message" maxlength="420" required placeholder="Dites en quelques mots comment E-Digit Shop vous a accompagné."></textarea>' +
                        '<label class="bzz-legal-consent" for="testimonial-legal"><input id="testimonial-legal" name="legalAccepted" type="checkbox" value="1" required><span>J’ai pris connaissance de la <a href="./confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>.</span></label>' +
                        '<label class="bzz-legal-consent" for="testimonial-publication"><input id="testimonial-publication" name="publicationConsent" type="checkbox" value="1" required><span>J’autorise la publication sur ce site de mon nom ou pseudonyme, de ma ville, de ma note et de mon message après validation. Ce témoignage est facultatif et sans effet sur mes achats.</span></label>' +
                        '<p>Vous pouvez retirer cet accord en écrivant à <a href="mailto:centreeaide@gmail.com">centreeaide@gmail.com</a>. Évitez les informations médicales ou confidentielles dans votre texte.</p>' +
                        '<button type="submit" class="site-btn">Envoyer mon témoignage</button>' +
                        '<p id="bzz-testimonial-feedback" class="bzz-testimonial-feedback" aria-live="polite"></p>' +
                    '</form>' +
                '</div>' +
            '</div>';

        section.innerHTML = '<div class="container"><details class="ed-home-reviews"' + (wasOpen ? ' open' : '') + '><summary><span>Les avis clients</span><strong>Lire et partager un avis <span aria-hidden="true">↗</span></strong></summary>' + section.innerHTML + '</details></div>';
        initTestimonialCarousel();
    }

    function hydrateTestimonials() {
        if (currentPage() !== "index.php" || !window.EDIGIT_API || typeof window.EDIGIT_API.testimonials !== "function") {
            return;
        }

        window.EDIGIT_API.testimonials().then(function (payload) {
            if (payload && Array.isArray(payload.testimonials)) {
                publicTestimonials = payload.testimonials.filter(function (item) {
                    return item && item.approved === true && item.hasPublicationConsent === true;
                });
                renderTestimonialsSection();
            }
        }).catch(function () {});
    }

    function submitTestimonialForm(form) {
        var feedback = document.getElementById("bzz-testimonial-feedback");
        var button = form.querySelector("button[type='submit']");
        var formData = new FormData(form);
        var payload = {
            name: String(formData.get("name") || "").trim(),
            city: String(formData.get("city") || "").trim(),
            rating: parseInt(formData.get("rating"), 10) || 5,
            message: String(formData.get("message") || "").trim(),
            legalAccepted: formData.get("legalAccepted") === "1",
            publicationConsent: formData.get("publicationConsent") === "1",
            website: String(formData.get("website") || "")
        };

        function setFeedback(message, type) {
            if (feedback) {
                feedback.textContent = message;
                feedback.className = "bzz-testimonial-feedback " + (type || "");
            }
        }

        if (!payload.name || payload.message.length < 20) {
            setFeedback("Ajoutez votre nom et un message d'au moins 20 caracteres.", "error");
            return;
        }

        if (!payload.legalAccepted || !payload.publicationConsent) {
            setFeedback("Consultez la politique de confidentialité et confirmez votre accord de publication.", "error");
            return;
        }

        if (!window.EDIGIT_API || typeof window.EDIGIT_API.submitTestimonial !== "function") {
            setFeedback("Témoignages indisponibles pour le moment.", "error");
            return;
        }

        if (button) {
            if (button.disabled) return;
            button.disabled = true;
            button.textContent = "Envoi...";
        }
        setFeedback("", "");

        window.EDIGIT_API.submitTestimonial(payload).then(function () {
            form.reset();
            renderTestimonialsSection();
            var freshFeedback = document.getElementById("bzz-testimonial-feedback");
            if (freshFeedback) {
                freshFeedback.textContent = "Merci, votre témoignage est en attente de validation.";
                freshFeedback.className = "bzz-testimonial-feedback success";
            }
            showToast("Témoignage envoyé");
        }).catch(function (error) {
            setFeedback((error && error.message) || "Impossible d’envoyer le témoignage.", "error");
        }).finally(function () {
            button = document.querySelector("#bzz-testimonial-form button[type='submit']");
            if (button) {
                button.disabled = false;
                button.textContent = "Envoyer mon témoignage";
            }
        });
    }

    function renderHomeSocialSection() {
        var section = insertSectionAfter("#bzz-testimonials", "bzz-follow-home", "bzz-follow-home spad");

        if (!section || currentPage() !== "index.php") {
            return;
        }

        section.innerHTML = '' +
            '<div class="container">' +
                '<div class="bzz-follow-panel">' +
                    '<div>' +
                        '<span>Communaute E-Digit</span>' +
                        '<h2>Suivez-nous</h2>' +
                        '<p>Retrouvez nos nouveautés, formations, offres et conseils sur Facebook et Instagram.</p>' +
                    '</div>' +
                    socialChipsMarkup("bzz-follow-socials") +
                '</div>' +
            '</div>';
    }

    function renderHomeBanner() {
        var banner = document.querySelector(".banner");
        var page = currentPage();
        var alphaMeta = byId("alphameta");
        var angelMoon = byId("angel-moon");
        var ismart = byId("ismart-s3");

        if (!banner || page !== "index.php") {
            return;
        }

        banner.classList.remove("set-bg");
        banner.classList.add("bzz-banner");
        banner.removeAttribute("data-setbg");
        banner.style.backgroundImage = "";
        banner.innerHTML = '' +
            '<div class="container">' +
                '<div class="row align-items-center">' +
                    '<div class="col-lg-6">' +
                        '<div class="bzz-banner-text">' +
                            '<span>Expérience digitale</span>' +
                            '<h2>Des couleurs plus nettes, une commande plus directe.</h2>' +
                            '<p>Chaque fiche garde les informations essentielles au premier regard : produit, prix, BV, disponibilité et contact local.</p>' +
                            '<a href="./boutique">Voir le catalogue</a>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-lg-6">' +
                        '<div class="bzz-banner-products">' +
                            [alphaMeta, angelMoon, ismart].filter(Boolean).map(function (product) {
                                return '' +
                                    '<a class="bzz-banner-product" href="' + escapeHtml(productUrl(product)) + '">' +
                                        productImage(product) +
                                        '<strong>' + escapeHtml(product.name) + '</strong>' +
                                        '<span>' + escapeHtml(categoryLabel(product.category)) + ' | ' + escapeHtml(formatBV(product)) + '</span>' +
                                    '</a>';
                            }).join("") +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function miniProduct(product) {
        return '' +
            '<div class="trend__item">' +
                '<div class="trend__item__pic bzz-trend-pic">' + productImage(product) + '</div>' +
                '<div class="trend__item__text">' +
                    '<h6><a href="' + escapeHtml(productUrl(product)) + '">' + escapeHtml(product.name) + '</a></h6>' +
                    '<div class="rating"><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i><i class="fa fa-star"></i></div>' +
                    '<div class="product__price">' + escapeHtml(formatPrice(product)) + '<span class="bzz-bv">' + escapeHtml(formatBV(product)) + '</span></div>' +
                '</div>' +
            '</div>';
    }

    function renderHomeTrend() {
        var row = document.querySelector(".trend .container > .row");
        var page = currentPage();
        var groups = [
            { title: "Nutrition", ids: ["alphameta", "alphavmax", "minoseed"] },
            { title: "Living", ids: ["evador", "ismart-s3-pillow", "ismart-s3"] },
            { title: "Packs", ids: ["pack-silver", "pack-platinum", "pack-diamond"] }
        ];

        if (!row || page !== "index.php") {
            return;
        }

        document.querySelectorAll(".trend").forEach(function (section) {
            section.classList.add("bzz-trend-section");
        });

        row.innerHTML = groups.map(function (group) {
            return '' +
                '<div class="col-lg-4 col-md-4 col-sm-6">' +
                    '<div class="trend__content bzz-trend-panel">' +
                        '<div class="section-title"><h4>' + escapeHtml(group.title) + '</h4></div>' +
                        group.ids.map(byId).filter(Boolean).map(miniProduct).join("") +
                    '</div>' +
                '</div>';
        }).join("");
    }

    function renderHomeDiscount() {
        var row = document.querySelector(".discount .container .row");
        var page = currentPage();
        var pack = byId("diamond-force");
        var orderContact = contactByRole("Commandes");

        if (!row || page !== "index.php" || !pack) {
            return;
        }

        var picks = ["zenbru", "ezeno", "alphaspin-straw"].map(byId).filter(Boolean);

        row.innerHTML = '' +
            '<div class="col-lg-6 p-0">' +
                '<div class="discount__pic bzz-discount-pic">' + picks.map(function (product) { return '<a href="' + escapeHtml(productUrl(product)) + '">' + productImage(product) + '</a>'; }).join("") + '</div>' +
            '</div>' +
            '<div class="col-lg-6 p-0">' +
                '<div class="discount__text">' +
                    '<div class="discount__text__title"><span>Expérience boutique</span><h2>Conseil direct</h2><h5><span>WhatsApp</span> ' + escapeHtml(orderContact.label || orderContact.phone) + '</h5></div>' +
                    '<p>Sélectionne tes produits, valide ton panier, puis confirme les détails avec E-Digit Shop à Kinshasa.</p>' +
                    '<a href="./checkout.php">Finaliser une commande</a>' +
                '</div>' +
            '</div>';
    }

    function renderServices() {
        var row = document.querySelector(".services .container > .row");

        if (!row) {
            return;
        }

        document.querySelectorAll(".services").forEach(function (section) {
            section.classList.add("bzz-service-band");
        });

        row.innerHTML = '' +
            '<div class="col-lg-3 col-md-4 col-sm-6"><div class="services__item"><i class="fa fa-map-marker"></i><h6>Kinshasa RDC</h6><p>Contact local et confirmation rapide</p></div></div>' +
            '<div class="col-lg-3 col-md-4 col-sm-6"><div class="services__item"><i class="fa fa-whatsapp"></i><h6>WhatsApp</h6><p>Commande envoyee directement</p></div></div>' +
            '<div class="col-lg-3 col-md-4 col-sm-6"><div class="services__item"><i class="fa fa-shopping-bag"></i><h6>Catalogue clair</h6><p>Prix, BV et categories visibles</p></div></div>' +
            '<div class="col-lg-3 col-md-4 col-sm-6"><div class="services__item"><i class="fa fa-check-circle"></i><h6>Avant paiement</h6><p>Stock et disponibilité confirmés</p></div></div>';
    }

    function renderProductShowcaseStrip() {
        var rows = document.querySelectorAll(".instagram .container-fluid > .row");
        var showcase = products.slice(0, 6);

        rows.forEach(function (row) {
            var wrapper = row.closest(".instagram");
            if (wrapper) {
                wrapper.classList.add("bzz-showcase-strip");
            }
            row.innerHTML = '<div class="col-lg-12"><div class="bzz-showcase-heading"><span>En vitrine</span><h4>Decouvrir les gammes</h4></div></div>' + showcase.map(function (product) {
                return '' +
                    '<div class="col-lg-2 col-md-4 col-sm-4 p-0">' +
                        '<a class="bzz-showcase-item" href="' + escapeHtml(productUrl(product)) + '">' +
                            productImage(product) +
                            '<span>' + escapeHtml(product.name) + '</span>' +
                        '</a>' +
                    '</div>';
            }).join("");
        });
    }

    function renderShopPage() {
        var sidebar = document.querySelector(".shop__sidebar");
        var container = document.querySelector(".shop .col-lg-9.col-md-9 > .row");
        var market = activeMarket();

        if (!sidebar || !container) {
            return;
        }

        if (document.querySelector('[data-server-category]')) {
            return;
        }

        if (document.querySelector('[data-server-catalog]')) {
            if (!products.length) {
                return;
            }
            var serverSearch = document.getElementById("bzz-shop-search");
            var serverSort = document.getElementById("bzz-shop-sort");
            if (serverSearch && !serverSearch.dataset.storeBound) {
                serverSearch.dataset.storeBound = "1";
                serverSearch.value = shopState.search;
                serverSearch.addEventListener("input", function () {
                    shopState.search = this.value;
                    renderShopProducts();
                });
            }
            if (serverSort && !serverSort.dataset.storeBound) {
                serverSort.dataset.storeBound = "1";
                serverSort.value = shopState.sort;
                serverSort.addEventListener("change", function () {
                    shopState.sort = this.value;
                    renderShopProducts();
                });
            }
            renderShopProducts();
            return;
        }

        sidebar.innerHTML = '' +
            '<div class="sidebar__categories bzz-shop-filter bzz-sidebar-panel">' +
                '<div class="section-title"><h2>Catégories</h2></div>' +
                '<ul>' +
                    '<li><button type="button" data-shop-category="all">Tous les produits <span>(' + products.length + ')</span></button></li>' +
                    categories.map(function (category) {
                        var count = products.filter(function (product) {
                            return product.category === category.id;
                        }).length;
                        return '<li><button type="button" data-shop-category="' + escapeHtml(category.id) + '">' + escapeHtml(category.label) + ' <span>(' + count + ')</span></button></li>';
                    }).join("") +
                '</ul>' +
            '</div>' +
            '<div class="sidebar__filter bzz-shop-note bzz-sidebar-panel">' +
                '<div class="section-title"><h2>Pays / tarif</h2></div>' +
                '<p>Grille active : ' + escapeHtml(market.label) + ' (' + escapeHtml(market.currencyLabel || market.currency) + '). Changez le pays pour afficher les bons prix avant commande.</p>' +
            '</div>';

        container.innerHTML = '' +
            '<div class="col-lg-12">' +
                '<div class="bzz-shop-head">' +
                    '<div>' +
                        '<span class="bzz-kicker">Catalogue E-Digit Shop</span>' +
                        '<h1>Boutique en ligne E-Digit Shop en RDC</h1>' +
                    '</div>' +
                    '<a href="./checkout.php">Voir mon panier</a>' +
                '</div>' +
            '</div>' +
            '<div class="col-lg-12">' +
                '<div class="bzz-store-toolbar">' +
                    '<input id="bzz-shop-search" type="search" placeholder="Rechercher un produit Bzzworld" value="' + escapeHtml(shopState.search) + '">' +
                    marketSelectMarkup("bzz-market-control--toolbar", "Pays / tarif") +
                    '<select id="bzz-shop-sort" aria-label="Trier les produits">' +
                        '<option value="featured">Mise en avant</option>' +
                        '<option value="price-asc">Prix croissant</option>' +
                        '<option value="price-desc">Prix decroissant</option>' +
                        '<option value="name">Nom</option>' +
                    '</select>' +
                '</div>' +
            '</div>' +
            '<div class="col-lg-12"><div id="bzz-shop-summary" class="bzz-shop-summary"></div></div>' +
            '<div id="bzz-shop-products" class="bzz-shop-grid row"></div>';

        var searchInput = document.getElementById("bzz-shop-search");
        var sortSelect = document.getElementById("bzz-shop-sort");

        if (sortSelect) {
            sortSelect.value = shopState.sort;
            sortSelect.addEventListener("change", function () {
                shopState.sort = this.value;
                renderShopProducts();
            });
        }

        if (searchInput) {
            searchInput.addEventListener("input", function () {
                shopState.search = this.value;
                renderShopProducts();
            });
        }

        renderShopProducts();
    }

    function renderShopProducts() {
        var grid = document.getElementById("bzz-shop-products");
        var summary = document.getElementById("bzz-shop-summary");
        var filtered = products.filter(function (product) {
            var matchCategory = shopState.category === "all" || product.category === shopState.category;
            var text = (product.name + " " + product.short + " " + product.description).toLowerCase();
            var matchSearch = !shopState.search || text.indexOf(shopState.search.toLowerCase()) !== -1;
            return matchCategory && matchSearch;
        });

        if (!grid) {
            return;
        }

        filtered.sort(function (a, b) {
            var aPrice = priceForMarket(a);
            var bPrice = priceForMarket(b);
            if (shopState.sort === "price-asc") {
                return (aPrice === null ? 999999999 : aPrice) - (bPrice === null ? 999999999 : bPrice);
            }
            if (shopState.sort === "price-desc") {
                return (bPrice || 0) - (aPrice || 0);
            }
            if (shopState.sort === "name") {
                return a.name.localeCompare(b.name);
            }
            return 0;
        });

        document.querySelectorAll("[data-shop-category]").forEach(function (link) {
            link.classList.toggle("active", link.getAttribute("data-shop-category") === shopState.category);
        });

        if (summary) {
            summary.textContent = filtered.length + " produit(s) trouve(s) | Tarif " + activeMarket().label + " en " + (activeMarket().currencyLabel || activeMarket().currency);
        }

        grid.innerHTML = filtered.length ? filtered.map(function (product) {
            return productCard(product, "col-lg-4 col-md-6");
        }).join("") : '<div class="col-lg-12"><div class="bzz-empty">Aucun produit ne correspond a ta recherche.</div></div>';

        applyBackgrounds(grid);
    }

    function renderProductDetails() {
        if (document.querySelector('[data-server-product]')) {
            return;
        }
        var container = document.querySelector(".product-details .container");
        var id = currentProductId() || "alphameta";
        var product = byId(id);

        if (!container || !product) {
            return;
        }

        var related = products.filter(function (item) {
            return item.id !== product.id && item.category === product.category;
        }).slice(0, 4);
        var market = activeMarket();
        var orderContact = contactByRole("Commandes");
        var orderUrl = "./checkout.php";
        var adviceUrl = productWhatsappUrl(product, "J'aimerais avoir un conseil avant de commander ce produit.", "Conseillère");

        setPageMeta(
            product.name + " | Produit bien-être RDC | E-Digit Shop",
            (product.name + " est disponible chez E-Digit Shop en RDC. Consultez le prix, les informations, la disponibilité et commandez en ligne ou via WhatsApp.").slice(0, 160)
        );

        container.innerHTML = '' +
            '<div class="row bzz-detail-shell">' +
                '<div class="col-lg-6">' +
                    '<div class="bzz-detail-media">' +
                        productImage(product) +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-6">' +
                    '<div class="product__details__text bzz-detail-text">' +
                        '<span class="bzz-detail-kicker">' + escapeHtml(categoryLabel(product.category)) + '</span>' +
                        '<h1>' + escapeHtml(product.name) + '<span>E-digit shop - tarif ' + escapeHtml(market.label) + '</span></h1>' +
                        '<div class="bzz-detail-pills"><span>' + escapeHtml(stockLabel(product)) + '</span><span>' + escapeHtml(formatBV(product) || "BV a confirmer") + '</span><span>' + escapeHtml(market.currencyLabel || market.currency) + '</span></div>' +
                        '<div class="product__details__price">' + escapeHtml(formatPrice(product)) + '<span class="bzz-bv">' + escapeHtml(formatBV(product)) + '</span></div>' +
                        '<p>' + escapeHtml(product.description) + '</p>' +
                        (product.category === "nutrition" || product.category === "living" || product.category === "beauty" ? '<p>Consultez la composition, les allergènes et les précautions d’usage sur l’étiquetage. Ces produits ne remplacent pas un avis médical ni un traitement. Pour une question de santé, consultez un professionnel qualifié.</p>' : '') +
                        '<p>Les BV (Business Volume) sont une unité commerciale du réseau. Ils ne sont ni une devise, ni un moyen de paiement, ni un placement et ne garantissent aucun revenu. <a href="./conditions-vente">Voir les conditions</a>.</p>' +
                        '<div class="product__details__button">' +
                            '<div class="quantity"><span>Quantite:</span><div class="bzz-qty"><button type="button" data-detail-dec>-</button><input id="bzz-detail-qty" type="text" value="1"><button type="button" data-detail-inc>+</button></div></div>' +
                            '<a class="cart-btn bzz-detail-whatsapp" href="' + escapeHtml(orderUrl) + '" data-order-product="' + escapeHtml(product.id) + '"><i class="fa fa-whatsapp"></i> Commander sur WhatsApp</a>' +
                            '<button type="button" class="cart-btn" data-add-to-cart="' + escapeHtml(product.id) + '" data-quantity-input="#bzz-detail-qty"><span class="icon_bag_alt"></span> Ajouter au panier</button>' +
                            '<button type="button" class="cart-btn bzz-detail-favorite" data-add-favorite="' + escapeHtml(product.id) + '"><span class="icon_heart_alt"></span> Ajouter aux favoris</button>' +
                            '<a class="cart-btn bzz-detail-advice" href="' + escapeHtml(adviceUrl) + '" target="_blank" rel="noopener"><i class="fa fa-comments-o"></i> Demander conseil</a>' +
                        '</div>' +
                        '<div class="product__details__widget bzz-detail-widget">' +
                            '<ul>' +
                                '<li><span>Disponibilité :</span><p>' + escapeHtml(stockLabel(product)) + '</p></li>' +
                                '<li><span>Tarif:</span><p>' + escapeHtml(market.label) + ' - ' + escapeHtml(formatPrice(product)) + '</p></li>' +
                                '<li><span>Categorie:</span><p>' + escapeHtml(categoryLabel(product.category)) + '</p></li>' +
                                '<li><span>BV:</span><p>' + escapeHtml(formatBV(product) || "A confirmer") + '</p></li>' +
                                '<li><span>Source:</span><p><a href="' + escapeHtml(productSourceUrl(product)) + '" target="_blank" rel="noopener">Fiche produit</a></p></li>' +
                                '<li><span>Contact:</span><p>WhatsApp ' + escapeHtml(orderContact.label || orderContact.phone) + ' | ' + escapeHtml(config.orderEmail) + '</p></li>' +
                            '</ul>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-12">' +
                    '<div class="product__details__tab">' +
                        '<ul class="nav nav-tabs" role="tablist">' +
                            '<li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabs-1" role="tab">Description</a></li>' +
                            '<li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabs-2" role="tab">Points cles</a></li>' +
                        '</ul>' +
                        '<div class="tab-content">' +
                            '<div class="tab-pane active" id="tabs-1" role="tabpanel"><h6>Description</h6><p>' + escapeHtml(product.description) + '</p></div>' +
                            '<div class="tab-pane" id="tabs-2" role="tabpanel"><h6>Points cles</h6><ul class="bzz-highlights">' + productHighlights(product).map(function (item) { return '<li>' + escapeHtml(item) + '</li>'; }).join("") + '</ul></div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="row bzz-related-row">' +
                '<div class="col-lg-12 text-center"><div class="related__title"><h5>PRODUITS ASSOCIES</h5></div></div>' +
                (related.length ? related : products.filter(function (item) { return item.id !== product.id; }).slice(0, 4)).map(function (item) {
                    return productCard(item, "col-lg-3 col-md-4 col-sm-6");
                }).join("") +
            '</div>';

        applyBackgrounds(container);
    }

    function renderCartPage() {
        var tableBody = document.querySelector(".shop__cart__table tbody");
        var totalBox = document.querySelector(".cart__total__procced");
        var cart = getCart();
        var subtotal = pricedSubtotal(cart);
        var totalBV = bvSubtotal(cart);
        var containsQuote = hasQuoteItem(cart);
        var pricing = discountSummary(subtotal);
        var market = activeMarket();

        if (!tableBody || !totalBox) {
            return;
        }

        tableBody.innerHTML = cart.length ? cart.map(function (item) {
            var product = byId(item.id);
            var price = product ? priceForMarket(product) : null;
            var lineTotal = product && typeof price === "number" ? price * item.quantity : null;
            var lineBV = product && typeof product.bv === "number" ? product.bv * item.quantity : null;

            if (!product) {
                return "";
            }

            return '' +
                '<tr>' +
                    '<td class="cart__product__item">' +
                        '<div class="bzz-cart-media">' + productImage(product) + '</div>' +
                        '<div class="cart__product__item__title"><h6>' + escapeHtml(product.name) + '</h6><p>' + escapeHtml(categoryLabel(product.category)) + ' | ' + escapeHtml(formatBV(product)) + '</p></div>' +
                    '</td>' +
                    '<td class="cart__price">' + escapeHtml(formatPrice(product)) + '</td>' +
                    '<td class="cart__quantity"><div class="bzz-qty"><button type="button" data-cart-dec="' + escapeHtml(item.id) + '">-</button><input type="text" value="' + item.quantity + '" data-cart-input="' + escapeHtml(item.id) + '"><button type="button" data-cart-inc="' + escapeHtml(item.id) + '">+</button></div></td>' +
                    '<td class="cart__total">' + escapeHtml(lineTotal === null ? "A confirmer" : formatPrice(lineTotal)) + '<span class="bzz-bv">' + escapeHtml(lineBV === null ? "" : formatBV(lineBV)) + '</span></td>' +
                    '<td class="cart__close"><button type="button" data-cart-remove="' + escapeHtml(item.id) + '"><span class="icon_close"></span></button></td>' +
                '</tr>';
        }).join("") : '<tr><td colspan="5"><div class="bzz-empty">Ton panier est vide. Ajoute un produit depuis la boutique.</div></td></tr>';

        var couponBox = document.querySelector('.discount__content');
        if (couponBox) couponBox.innerHTML = '<h6>Code complémentaire</h6><div class="bzz-discount-control"><input id="bzz-discount-code" type="text" placeholder="Code facultatif"><button type="button" data-apply-discount>Appliquer</button></div><p>Les promotions éligibles sont déjà appliquées automatiquement.</p>';
        totalBox.innerHTML = '' +
            '<h6>Total panier</h6>' +
            deliveryFieldsMarkup() +
            promotionFieldsMarkup() +
            '<div data-promotion-summary aria-live="polite">' + promotionSummaryMarkup(pricing) + '</div>' +
            '<ul>' +
                '<li>Tarif applique <span>' + escapeHtml(market.label) + '</span></li>' +
                '<li>Sous-total chiffre <span>' + escapeHtml(formatPrice(subtotal)) + '</span></li>' +
                ('<li>Remise <span data-pricing-discount>' + escapeHtml(formatPrice(pricing.amount)) + '</span></li>') +
                '<li>Total BV <span>' + escapeHtml(formatBV(totalBV)) + '</span></li>' +
                '<li>Livraison <span data-delivery-fee>' + escapeHtml(deliveryFeeLabel(pricing.delivery)) + '</span></li>' +
                '<li><b data-total-label>' + (pricing.delivery.included ? 'Total livraison incluse' : 'Total hors livraison') + '</b> <span data-pricing-total>' + escapeHtml(containsQuote || pricing.delivery.error ? "A confirmer" : formatPrice(pricing.total)) + '</span></li>' +
            '</ul>' +
            '<a href="./checkout.php" class="primary-btn' + (cart.length ? "" : " disabled") + '">Valider la commande</a>';

        document.querySelectorAll(".cart__btn a").forEach(function (link) {
            link.setAttribute("href", "./boutique");
            link.textContent = "Continuer mes achats";
        });

        document.querySelectorAll(".update__btn a").forEach(function (link) {
            link.setAttribute("href", "#");
            link.setAttribute("data-clear-cart", "true");
            link.innerHTML = '<span class="icon_loading"></span> Vider le panier';
        });
    }

    function renderCheckoutPage() {
        var form = document.querySelector(".checkout__form");
        var cart = getCart();
        var subtotal = pricedSubtotal(cart);
        var totalBV = bvSubtotal(cart);
        var containsQuote = hasQuoteItem(cart);
        var pricing = discountSummary(subtotal);
        var market = activeMarket();
        var phone = contactByRole("Commandes").label || contactByRole("Commandes").phone || config.whatsappNumber || "+243849268413";
        var email = config.orderEmail || "centreeaide@gmail.com";
        var orderItems = cart.length ? cart.map(function (item, index) {
            var product = byId(item.id);
            var price = product ? priceForMarket(product) : null;
            var lineTotal = product && typeof price === "number" ? formatPrice(price * item.quantity) : "A confirmer";
            var lineBV = product && typeof product.bv === "number" ? formatBV(product.bv * item.quantity) : "";

            return product ? '<li><span>' + String(index + 1).padStart(2, "0") + '. ' + escapeHtml(product.name) + ' x' + item.quantity + '<small>' + escapeHtml(lineBV) + '</small></span><strong>' + escapeHtml(lineTotal) + '</strong></li>' : "";
        }).join("") : '<li class="bzz-checkout-empty"><span>Panier vide</span><strong>0</strong></li>';

        if (!form) {
            return;
        }

        form.id = "bzz-checkout-form";
        form.classList.add("bzz-checkout-form");
        form.innerHTML = '' +
            '<div class="bzz-checkout-head">' +
                '<span class="bzz-kicker">Validation E-digit shop</span>' +
                '<h2>Finaliser la commande</h2>' +
                '<p>Remplis tes coordonnées. La commande est enregistrée puis confirmée par un conseiller pour vérifier le stock, le prix final et la disponibilité.</p>' +
            '</div>' +
            '<div class="row">' +
                '<div class="col-lg-7">' +
                    '<div class="bzz-checkout-card">' +
                        '<h5>Informations client</h5>' +
                        '<p id="bzz-checkout-account-note" class="bzz-checkout-account-note" hidden></p>' +
                        '<div class="row">' +
                            '<div class="col-md-6"><div class="checkout__form__input"><label for="checkout-firstName">Nom <span>*</span></label><input id="checkout-firstName" name="firstName" type="text" required placeholder="Votre nom"></div></div>' +
                            '<div class="col-md-6"><div class="checkout__form__input"><label for="checkout-lastName">Post-nom / Prenom</label><input id="checkout-lastName" name="lastName" type="text" placeholder="Prenom ou post-nom"></div></div>' +
                            '<div class="col-md-6"><div class="checkout__form__input"><label for="checkout-phone">Telephone WhatsApp <span>*</span></label><input id="checkout-phone" name="phone" type="tel" required placeholder="+243..."></div></div>' +
                            '<div class="col-md-6"><div class="checkout__form__input"><label for="checkout-email">Email</label><input id="checkout-email" name="email" type="email" placeholder="email@exemple.com"></div></div>' +
                            '<div class="col-md-12"><div class="checkout__form__input"><label for="checkout-address1">Adresse <span>*</span></label><input id="checkout-address1" name="address1" type="text" required placeholder="Commune, ville, avenue"></div></div>' +
                            '<div class="col-md-6"><div class="checkout__form__input"><label for="checkout-city">Ville</label><input id="checkout-city" name="city" type="text" value="' + escapeHtml(market.id === "rdc" ? "Kinshasa" : "") + '" placeholder="Votre ville"></div></div>' +
                            '<div class="col-md-6"><div class="checkout__form__input"><span class="bzz-field-label">Pays / tarif</span>' + marketSelectMarkup("bzz-market-control--checkout", "Tarif", "market") + '<input name="country" type="hidden" value="' + escapeHtml(market.country || market.label) + '"></div></div>' +
                            '<div class="col-md-12"><div class="checkout__form__input"><label for="checkout-notes">Notes</label><textarea id="checkout-notes" name="notes" placeholder="Precision livraison, produit souhaite, heure de contact"></textarea></div></div>' +
                            '<div class="col-md-12"><label class="bzz-legal-consent" for="checkout-legal"><input id="checkout-legal" name="legalAccepted" type="checkbox" value="1" required><span>J accepte les <a href="./conditions-vente" target="_blank">conditions de vente</a> et la <a href="./confidentialite" target="_blank">politique de confidentialite</a>.</span></label></div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-5">' +
                    '<div class="checkout__order bzz-checkout-order">' +
                        '<h5>Resume panier</h5>' +
                        '<div class="bzz-order-lines"><ul>' + orderItems + '</ul></div>' +
                        '<div class="checkout__order__total bzz-order-total">' +
                            '<ul>' +
                                '<li>Tarif applique <span>' + escapeHtml(market.label) + '</span></li>' +
                                '<li>Sous-total chiffre <span>' + escapeHtml(formatPrice(subtotal)) + '</span></li>' +
                                ('<li>Remise <span data-pricing-discount>' + escapeHtml(formatPrice(pricing.amount)) + '</span></li>') +
                                '<li>Total BV <span>' + escapeHtml(formatBV(totalBV)) + '</span></li>' +
                                '<li>Livraison <span data-delivery-fee>' + escapeHtml(deliveryFeeLabel(pricing.delivery)) + '</span></li>' +
                '<li><b data-total-label>' + (pricing.delivery.included ? 'Total livraison incluse' : 'Total hors livraison') + '</b> <span data-pricing-total>' + escapeHtml(containsQuote || pricing.delivery.error ? "A confirmer" : formatPrice(pricing.total)) + '</span></li>' +
                            '</ul>' +
                        '</div>' +
                        deliveryFieldsMarkup() +
            promotionFieldsMarkup() +
                        '<div data-promotion-summary aria-live="polite">' + promotionSummaryMarkup(pricing) + '</div>' +
                        '<div class="bzz-discount-box">' +
                            '<label for="bzz-discount-code">Code promo</label>' +
                            '<div class="bzz-discount-control">' +
                                '<input id="bzz-discount-code" data-auto-discount="' + !!(pricing.discount && pricing.discount.rules && pricing.discount.rules.automatic) + '" type="text" value="' + escapeHtml(pricing.discount ? pricing.discount.code : "") + '" placeholder="E-DIGIT10">' +
                                '<button type="button" data-apply-discount>Appliquer</button>' +
                            '</div>' +
                            (pricing.discount ? '<button class="bzz-discount-remove" type="button" data-clear-discount>Retirer le code</button>' : '') +
                        '</div>' +
                        '<div class="checkout__order__widget bzz-order-note">' +
                            '<p><strong>WhatsApp:</strong> ' + escapeHtml(phone) + '</p>' +
                            '<p><strong>Email:</strong> ' + escapeHtml(email) + '</p>' +
                            '<p>Aucun paiement automatique. E-digit shop confirme la commande avant validation finale.</p>' +
                        '</div>' +
                        '<button type="submit" class="site-btn bzz-checkout-submit"' + (cart.length ? "" : " disabled") + '>Envoyer la commande</button>' +
                        '<a class="bzz-checkout-back" href="./boutique">Continuer mes achats</a>' +
                    '</div>' +
                '</div>' +
            '</div>';

        var coupon = document.querySelector(".coupon__link");
        if (coupon) {
            coupon.classList.add("bzz-checkout-notice");
            coupon.innerHTML = '<span class="icon_tag_alt"></span> Les promotions éligibles sont appliquées automatiquement. Un code complémentaire peut être saisi dans le résumé.';
        }

        restoreCheckoutValues(loadCheckoutDraft());
        syncMarketControls();
        hydrateCheckoutCustomer();
        if (!cart.length) {
            try {
                var receipt = JSON.parse(sessionStorage.getItem(checkoutReceiptKey) || "null");
                if (receipt && typeof receipt.number === "string" && /^ED[A-Z0-9-]{1,80}$/i.test(receipt.number) &&
                        Number(receipt.expiresAt) > Date.now()) {
                    var receiptUrl = checkoutReceipt && checkoutReceipt.number === receipt.number ? checkoutReceipt.url :
                        whatsappOrderUrl("Bonjour E-Digit Shop, je souhaite confirmer la commande " + receipt.number + ".");
                    showCheckoutConfirmation(receipt.number, receiptUrl, false, true);
                } else {
                    sessionStorage.removeItem(checkoutReceiptKey);
                }
            } catch (error) {}
        }
    }

    function captureCheckoutValues() {
        var form = document.getElementById("bzz-checkout-form");
        var values = {};

        if (!form) {
            return null;
        }

        form.querySelectorAll("input[name], textarea[name], select[name]").forEach(function (control) {
            if (control.type === "checkbox" || control.type === "radio" || control.type === "password") return;
            values[control.name] = control.value;
        });

        return values;
    }

    function saveCheckoutDraft(values) {
        // Customer details stay in this page's memory, never browser storage.
        checkoutDraft = values ? Object.assign({}, values) : null;
    }

    function loadCheckoutDraft() {
        try {
            sessionStorage.removeItem(checkoutDraftKey);
            sessionStorage.removeItem("edigit_last_order_v1");
        } catch (error) {}
        return checkoutDraft;
    }

    function clearCheckoutDraft() {
        checkoutDraft = null;
        try {
            sessionStorage.removeItem(checkoutDraftKey);
        } catch (error) {}
    }

    function restoreCheckoutValues(values) {
        var form = document.getElementById("bzz-checkout-form");

        if (!form || !values) {
            return;
        }

        form.querySelectorAll("input[name], textarea[name], select[name]").forEach(function (control) {
            if (control.type === "checkbox" || control.type === "radio" || control.type === "password") return;
            if (control.name !== "market" && control.name !== "country" && control.name !== "promotionCountry" && control.name !== "deliveryRateId" && Object.prototype.hasOwnProperty.call(values, control.name)) {
                control.value = values[control.name];
            }
        });
    }

    function renderPricingSurfaces(checkoutValues) {
        renderHeader();
        renderHomeCategories();
        renderHomeEditorial();
        renderHomeProducts();
        renderEbooksPage();
        renderTestimonialsSection();
        renderHomeBanner();
        renderHomeTrend();
        renderProductShowcaseStrip();
        renderShopPage();
        renderProductDetails();
        renderCartPage();
        renderCheckoutPage();
        restoreCheckoutValues(checkoutValues || loadCheckoutDraft());
        syncMarketControls();
    }

    function setActiveMarket(id) {
        var next = normalizeMarketId(id);

        if (next === activeMarketId) {
            syncMarketControls();
            return;
        }

        activeMarketId = next;
        if (next !== "rdc") { deliverySelection = {included: false, rateId: ""}; saveDeliveryChoice(); }
        promotionSelection.country = next === "rdc" ? "CD" : (next === "usa" ? "US" : "");
        writeLocalValue(marketKey, activeMarketId);
        renderPricingSurfaces(captureCheckoutValues());
        showToast("Tarif " + activeMarket().label + " applique");
    }

    function applyDiscountCode() {
        var input = document.getElementById("bzz-discount-code");
        var code = normalizeCode(input ? input.value : "");
        var discount = loadDiscounts().find(function (item) {
            return item.code === code;
        });

        if (!code) {
            showToast("Entre un code promo");
            return;
        }

        if (!discount || !promotionEligible(discount, promotionContext())) {
            removeLocalValue(appliedDiscountKey);
            renderCartPage();
            renderCheckoutPage();
            showToast("Code promo invalide ou inactif");
            return;
        }

        writeLocalValue(appliedDiscountKey, discount.code);
        renderCartPage();
        renderCheckoutPage();
        showToast("Code promo applique");
    }

    function clearDiscountCode() {
        removeLocalValue(appliedDiscountKey);
        renderCartPage();
        renderCheckoutPage();
        showToast("Code promo retire");
    }

    function setCheckoutFieldNames(form) {
        var fields = ["firstName", "lastName", "country", "address1", "address2", "city", "state", "zip", "phone", "email", "password", "notes"];
        form.querySelectorAll(".checkout__form__input input, .checkout__form__input textarea").forEach(function (input, index) {
            if (!input.name) {
                input.name = fields[index] || "field" + index;
            }
        });
    }

    function showCheckoutConfirmation(number, whatsappUrl, sentToWhatsapp, recorded) {
        var form = document.getElementById("bzz-checkout-form");
        var panel;
        var title;
        var message;
        var link;

        if (!form) {
            return;
        }

        panel = document.createElement("div");
        var previousPanel = form.querySelector(".bzz-checkout-success");
        if (previousPanel) previousPanel.remove();
        panel.className = "bzz-checkout-success";
        panel.setAttribute("role", "status");
        title = document.createElement("strong");
        message = document.createElement("p");
        title.textContent = number ? "Commande " + number + " enregistrée" : (recorded ? "Commande enregistrée" : "Commande non enregistrée");
        message.textContent = recorded ?
            "Votre commande est enregistrée. WhatsApp s’ouvre avec le message préparé : appuyez sur Envoyer pour le transmettre au conseiller. Si l’ouverture échoue, utilisez le lien ci-dessous." :
            "Le service d’enregistrement est indisponible. Votre panier est conservé : rechargez la page puis réessayez.";
        panel.appendChild(title);
        panel.appendChild(message);
        if (/^https:\/\/wa\.me\/\d{6,15}\?text=[^\s]*$/.test(whatsappUrl || "") && recorded && number) {
            link = document.createElement("a");
            link.className = "site-btn bzz-whatsapp-send";
            link.href = whatsappUrl;
            link.target = "_self";
            link.rel = "noopener";
            link.setAttribute("data-order-number", number || "");
            link.setAttribute("data-order-recorded", recorded ? "true" : "false");
            link.textContent = "Ouvrir la commande dans WhatsApp";
            panel.appendChild(link);
        }
        form.insertBefore(panel, form.firstChild);
    }

    function buildCheckoutMessage(formData, cart, subtotal, totalBV, containsQuote, pricing, market, number) {
        var lines = [
            "Nouvelle commande E-digit shop",
            number ? "Numéro : " + number : "",
            "",
            "Tarif: " + market.label + " (" + (market.currencyLabel || market.currency) + ")",
            "Client: " + [formData.get("firstName"), formData.get("lastName")].filter(Boolean).join(" "),
            "Telephone: " + (formData.get("phone") || ""),
            "Email: " + (formData.get("email") || ""),
            "Adresse: " + [formData.get("address1"), formData.get("address2"), formData.get("city"), formData.get("state"), formData.get("country"), formData.get("zip")].filter(Boolean).join(", "),
            "",
            "Produits:"
        ].filter(function (line, index) {
            return index !== 1 || line;
        });

        cart.forEach(function (item) {
            var product = byId(item.id);
            var price = product ? priceForMarket(product) : null;
            var total = product && typeof price === "number" ? formatPrice(price * item.quantity) : "A confirmer";
            var lineBV = product && typeof product.bv === "number" ? formatBV(product.bv * item.quantity) : "BV a confirmer";
            if (product) {
                lines.push("- " + product.name + " x" + item.quantity + " = " + total + " | " + lineBV);
            }
        });

        lines.push("");
        lines.push("Sous-total chiffre: " + formatPrice(subtotal));
        if (pricing.delivery && pricing.delivery.included && !pricing.delivery.error) lines.push("Livraison à " + pricing.delivery.commune + " : " + formatPrice(pricing.delivery.fee));
        else lines.push("Livraison non incluse — à confirmer avant paiement.");
        (pricing.gifts || []).forEach(function (gift) { lines.push("Cadeau offert : " + gift.label + " — " + gift.code); });
        if (pricing.discount) {
            lines.push("Code promo: " + pricing.discount.code + " (-" + formatPrice(pricing.amount) + ")");
        }
        lines.push("Total BV: " + formatBV(totalBV));
        lines.push("Total: " + (containsQuote ? "A confirmer" : formatPrice(pricing.total)));
        lines.push("Notes: " + (formData.get("notes") || ""));

        return lines.join("\n");
    }

    function whatsappOrderUrl(message) {
        var phone = contactByRole("Commandes").phone || config.whatsappNumber || "+243849268413";
        return "https://wa.me/" + digitsOnly(phone) + "?text=" + encodeURIComponent(message);
    }

    function clearCheckoutAfterWhatsapp(number, order, recorded, whatsappUrl) {
        saveCart([]);
        checkoutReceipt = {number: number, url: whatsappUrl};
        if (order) {
            try {
                sessionStorage.removeItem("edigit_last_order_v1");
                sessionStorage.setItem(checkoutReceiptKey, JSON.stringify({number: number, expiresAt: Date.now() + 3600000}));
            } catch (error) {}
        }
        removeLocalValue(appliedDiscountKey);
        clearCheckoutDraft();
        renderCartCount();
        renderCartPage();
        renderCheckoutPage();
        renderHeader();
        syncMarketControls();
        showCheckoutConfirmation(number, whatsappUrl, false, recorded);
    }

    function submitCheckout(form) {
        var cart = getCart();
        var formData = new FormData(form);
        var subtotal = pricedSubtotal(cart);
        var totalBV = bvSubtotal(cart);
        var containsQuote = hasQuoteItem(cart);
        var pricing = discountSummary(subtotal, {country: formData.get("promotionCountry") || ""}, {included: formData.get("includeDelivery") === "1", rateId: formData.get("deliveryRateId") || ""});
        var market = activeMarket();
        var submitButton = form.querySelector("[type='submit']");
        if (submitButton && submitButton.disabled) return;

        if (!cart.length) {
            showToast("Le panier est vide");
            return;
        }

        if (!formData.get("firstName") || !formData.get("phone") || !formData.get("address1")) {
            showToast("Complète le nom, le téléphone et l'adresse");
            return;
        }

        if (!String(formData.get("phone")).replace(/\D/g, "").match(/^\d{6,15}$/)) {
            showToast("Entre un numéro WhatsApp valide");
            return;
        }
        if (formData.get("legalAccepted") !== "1") {
            showToast("Accepte les conditions et la politique de confidentialite");
            return;
        }

        if (pricing.delivery && pricing.delivery.error) { showToast(pricing.delivery.error); return; }
        var checkoutMessage = buildCheckoutMessage(formData, cart, subtotal, totalBV, containsQuote, pricing, market, "");
        var checkoutWhatsappUrl = whatsappOrderUrl(checkoutMessage);

        if (window.EDIGIT_API && window.EDIGIT_API.isAvailable()) {
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = "Enregistrement...";
            }

            window.EDIGIT_API.createOrder({
                market: activeMarketId,
                discountCode: pricing.discount ? pricing.discount.code : "",
                promotionCountry: formData.get("promotionCountry") || "",
                includeDelivery: formData.get("includeDelivery") === "1",
                deliveryRateId: formData.get("deliveryRateId") || "",
                notes: formData.get("notes") || "",
                legalAccepted: true,
                customer: {
                    firstName: formData.get("firstName") || "",
                    lastName: formData.get("lastName") || "",
                    phone: formData.get("phone") || "",
                    email: formData.get("email") || "",
                    address1: formData.get("address1") || "",
                    address2: formData.get("address2") || "",
                    city: formData.get("city") || "",
                    country: formData.get("country") || market.country || market.label
                },
                items: cart.map(function (item) {
                    return {
                        id: item.id,
                        quantity: item.quantity
                    };
                })
            }).then(function (response) {
                var number = response && response.order ? response.order.number : "";
                var order = (response && response.order) || {};
                pricing = {discount: order.discountAmount > 0 ? {code: order.discountCode} : null,
                    amount: Number(order.discountAmount || 0), gifts: (order.promotions && order.promotions.gifts) || [], delivery: order.delivery || {included:false,fee:0}, total: order.total};
                var message = buildCheckoutMessage(formData, cart, order.subtotal, order.totalBv, order.containsQuote, pricing, market, number);
                var whatsappUrl = whatsappOrderUrl(message);
                if (!number) throw new Error("La confirmation de commande est incomplète. Votre panier est conservé.");
                clearCheckoutAfterWhatsapp(number, order, true, whatsappUrl);
                try {
                    window.location.href = whatsappUrl;
                } catch (navigationError) {
                    showToast("Commande enregistrée. Utilisez le lien pour ouvrir WhatsApp.");
                }
            }).catch(function (error) {
                showToast((error && error.message) || "Impossible d'enregistrer la commande");
            }).finally(function () {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = "Envoyer la commande";
                }
            });
            return;
        }

        showCheckoutConfirmation("", checkoutWhatsappUrl, false, false);
        showToast("Votre panier est conservé. Rechargez la page puis réessayez.");
    }

    function submitContactForm(form) {
        var formData = new FormData(form);
        if (formData.get("legalAccepted") !== "1") {
            showToast("Consultez et acceptez la politique de confidentialité avant l’envoi.");
            return;
        }
        var lines = [
            "Nouvelle demande E-digit shop",
            "",
            "Nom: " + (formData.get("name") || ""),
            "Telephone: " + (formData.get("phone") || ""),
            "Sujet: " + (formData.get("subject") || ""),
            "Message: " + (formData.get("message") || "")
        ];

        window.open(whatsappUrl(contactByRole("Commandes").phone, lines.join("\n")), "_blank", "noopener,noreferrer");
    }

    function applyBackgrounds(root) {
        (root || document).querySelectorAll(".set-bg").forEach(function (item) {
            var bg = safeImageUrl(item.getAttribute("data-setbg"));
            if (bg) {
                item.style.backgroundImage = 'url("' + bg.replace(/"/g, "%22") + '")';
            }
        });
    }

    function releasePreloader() {
        var loader = document.querySelector(".loader");
        var preloader = document.getElementById("preloder");

        if (loader) {
            loader.style.display = "none";
        }

        if (preloader) {
            preloader.style.display = "none";
        }
    }

    function showToast(message) {
        var toast = document.getElementById("bzz-toast");

        if (!toast) {
            toast = document.createElement("div");
            toast.id = "bzz-toast";
            document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.classList.add("active");
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(function () {
            toast.classList.remove("active");
        }, 2200);
    }

    function addToFavorites(productId) {
        if (!window.EDIGIT_API || !window.EDIGIT_API.favorites) {
            showToast("Favoris indisponibles pour le moment.");
            return;
        }

        window.EDIGIT_API.favorites.add(productId).then(function () {
            showToast("Produit ajouté aux favoris.");
        }).catch(function (error) {
            if (error && error.status === 401) {
                showToast("Connectez-vous pour enregistrer vos favoris.");
                window.setTimeout(function () {
                    window.location.href = "./login.php";
                }, 850);
                return;
            }
            showToast((error && error.message) || "Impossible d'ajouter ce favori.");
        });
    }

    function wireEvents() {
        document.addEventListener("error", function (event) {
            var image = event.target;
            if (!image || image.tagName !== "IMG" || !image.hasAttribute("data-image-fallback")) return;
            image.style.display = "none";
            if (image.nextElementSibling) image.nextElementSibling.style.display = "inline-flex";
        }, true);
        document.addEventListener("click", function (event) {
            var orderButton = event.target.closest("[data-order-product]");
            if (orderButton) {
                event.preventDefault();
                var orderId = orderButton.getAttribute("data-order-product");
                var orderQuantity = orderButton.classList.contains("bzz-detail-whatsapp") ? document.querySelector("#bzz-detail-qty") : null;
                var added = addToCart(orderId, orderQuantity ? orderQuantity.value : 1);
                if (added || getCart().some(function (item) { return item.id === orderId; })) {
                    window.location.href = new URL("./checkout.php", document.baseURI).href;
                }
                return;
            }
            var addButton = event.target.closest("[data-add-to-cart]");
            var favoriteButton = event.target.closest("[data-add-favorite]");
            var categoryButton = event.target.closest("[data-shop-category]");
            var homeCategoryButton = event.target.closest("[data-home-product-category]");
            var cartInc = event.target.closest("[data-cart-inc]");
            var cartDec = event.target.closest("[data-cart-dec]");
            var cartRemove = event.target.closest("[data-cart-remove]");
            var clearCart = event.target.closest("[data-clear-cart]");
            var detailInc = event.target.closest("[data-detail-inc]");
            var detailDec = event.target.closest("[data-detail-dec]");
            var heroDirection = event.target.closest("[data-hero-direction]");
            var heroIndexButton = event.target.closest("[data-hero-index]");
            var applyDiscount = event.target.closest("[data-apply-discount]");
            var clearDiscount = event.target.closest("[data-clear-discount]");
            

            if (heroDirection) {
                event.preventDefault();
                homeHeroPauseUntil = Date.now() + 12000;
                moveHomeHero(parseInt(heroDirection.getAttribute("data-hero-direction"), 10) || 1);
                return;
            }

            if (heroIndexButton) {
                event.preventDefault();
                homeHeroPauseUntil = Date.now() + 12000;
                moveHomeHero(0, parseInt(heroIndexButton.getAttribute("data-hero-index"), 10) || 0);
                return;
            }

            if (addButton) {
                var inputSelector = addButton.getAttribute("data-quantity-input");
                var input = inputSelector ? document.querySelector(inputSelector) : null;
                event.preventDefault();
                if (addButton.closest(".home-hero")) homeHeroPauseUntil = Date.now() + 12000;
                addToCart(addButton.getAttribute("data-add-to-cart"), input ? input.value : 1);
            }

            if (favoriteButton) {
                event.preventDefault();
                addToFavorites(favoriteButton.getAttribute("data-add-favorite"));
            }

            if (categoryButton) {
                event.preventDefault();
                shopState.category = categoryButton.getAttribute("data-shop-category");
                renderShopProducts();
            }

            if (homeCategoryButton) {
                event.preventDefault();
                setHomeProductCategory(homeCategoryButton.getAttribute("data-home-product-category"));
            }

            if (cartInc) {
                event.preventDefault();
                var incId = cartInc.getAttribute("data-cart-inc");
                var incItem = getCart().find(function (item) { return item.id === incId; });
                updateQuantity(incId, incItem ? incItem.quantity + 1 : 1);
            }

            if (cartDec) {
                event.preventDefault();
                var decId = cartDec.getAttribute("data-cart-dec");
                var decItem = getCart().find(function (item) { return item.id === decId; });
                updateQuantity(decId, decItem ? decItem.quantity - 1 : 0);
            }

            if (cartRemove) {
                event.preventDefault();
                removeFromCart(cartRemove.getAttribute("data-cart-remove"));
            }

            if (clearCart) {
                event.preventDefault();
                saveCart([]);
                renderCartPage();
                renderCheckoutPage();
            }

            if (detailInc || detailDec) {
                var qty = document.getElementById("bzz-detail-qty");
                if (qty) {
                    if (qty.closest(".home-hero")) homeHeroPauseUntil = Date.now() + 12000;
                    var current = parseInt(qty.value, 10) || 1;
                    var maximum = parseInt(qty.max, 10);
                    var next = Math.max(detailInc ? current + 1 : current - 1, 1);
                    qty.value = Number.isFinite(maximum) ? Math.min(next, maximum) : next;
                }
            }

            if (applyDiscount) {
                event.preventDefault();
                applyDiscountCode();
            }

            if (clearDiscount) {
                event.preventDefault();
                clearDiscountCode();
            }

        });

        document.addEventListener("keydown", function (event) {
            var homeCategoryButton = event.target.closest("[data-home-product-category]");

            if (homeCategoryButton && (event.key === "Enter" || event.key === " ")) {
                event.preventDefault();
                setHomeProductCategory(homeCategoryButton.getAttribute("data-home-product-category"));
                return;
            }

            if (event.key === "Enter" && event.target && event.target.id === "bzz-discount-code") {
                event.preventDefault();
                applyDiscountCode();
            }
        });

        document.addEventListener("change", function (event) {
            var marketSelect = event.target.closest("[data-market-select]");
            var input = event.target.closest("[data-cart-input]");
            var checkoutControl = event.target.closest("#bzz-checkout-form input[name], #bzz-checkout-form textarea[name], #bzz-checkout-form select[name]");

            if (marketSelect) {
                setActiveMarket(marketSelect.value);
                return;
            }

            if (input) {
                updateQuantity(input.getAttribute("data-cart-input"), input.value);
            }

            var promotionField = event.target.closest('[data-promotion-field]');
            if (promotionField) {
                promotionSelection.country = (document.querySelector('[name="promotionCountry"]') || {}).value || "";
                refreshPromotionResults();
            }
            if (event.target.closest('[data-delivery-field]')) {
                deliverySelection = {included: !!(document.querySelector('[name="includeDelivery"]') || {}).checked,
                    rateId: (document.querySelector('[name="deliveryRateId"]') || {}).value || ""};
                saveDeliveryChoice();
                refreshPromotionResults();
            }
            if (checkoutControl) {
                saveCheckoutDraft(captureCheckoutValues());
            }
        });

        document.querySelectorAll(".search-model-form").forEach(function (form) {
            form.addEventListener("submit", function (event) {
                var query = form.querySelector("input") ? form.querySelector("input").value.trim() : "";
                event.preventDefault();
                if (query) {
                    window.location.href = "./boutique?search=" + encodeURIComponent(query);
                }
            });
        });

        document.addEventListener("submit", function (event) {
            var testimonialForm = event.target.closest("#bzz-testimonial-form");
            var checkoutForm = event.target.closest("#bzz-checkout-form, .checkout__form");

            if (testimonialForm) {
                event.preventDefault();
                submitTestimonialForm(testimonialForm);
                return;
            }

            if (checkoutForm) {
                event.preventDefault();
                saveCheckoutDraft(captureCheckoutValues());
                submitCheckout(checkoutForm);
            }
        });

        var contactForm = document.getElementById("bzz-contact-form");
        if (contactForm) {
            contactForm.addEventListener("submit", function (event) {
                event.preventDefault();
                submitContactForm(contactForm);
            });
        }
    }

    function init() {
        loadCheckoutDraft();
        try {
            var storedReceipt = JSON.parse(sessionStorage.getItem(checkoutReceiptKey) || "null");
            if (!storedReceipt || typeof storedReceipt.number !== "string" || !/^ED[A-Z0-9-]{1,80}$/i.test(storedReceipt.number) ||
                    Number(storedReceipt.expiresAt) <= Date.now() || !Number.isFinite(Number(storedReceipt.expiresAt)) || storedReceipt.url) {
                sessionStorage.removeItem(checkoutReceiptKey);
            }
        } catch (error) { try { sessionStorage.removeItem(checkoutReceiptKey); } catch (storageError) {} }
        renderHeader();
        renderFooter();
        renderBreadcrumbs();
        renderContactPage();
        renderHomeCategories();
        renderHomeEditorial();
        renderHomeProducts();
        renderEbooksPage();
        renderTestimonialsSection();
        hydrateTestimonials();
        renderHomeBanner();
        renderHomeTrend();
        renderHomeDiscount();
        renderServices();
        renderProductShowcaseStrip();
        renderShopPage();
        renderProductDetails();
        renderCartPage();
        renderCheckoutPage();
        wireEvents();
        window.setInterval(refreshPromotionResults, 1000);
        document.addEventListener("visibilitychange", refreshPromotionResults);
        applyBackgrounds(document);
        syncMarketControls();
        window.setTimeout(releasePreloader, 600);
        loadBackendCatalog();
    }

    init();
})();
