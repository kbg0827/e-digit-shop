/* Bzzworld catalogue data.
   Prices and BV are based on the country price sheets provided on 2026-06-19. */
(function () {
    "use strict";

    window.BZZWORLD_STORE_CONFIG = {
        currency: "USD",
        defaultMarket: "rdc",
        deliveryFee: 0,
        pricesAreIndicative: false,
        whatsappNumber: "+243849268413",
        orderEmail: "centreeaide@gmail.com"
    };

    // Contacts et liens modifiables facilement pour tout le site.
    window.EDIGIT_SITE_CONTACTS = [
        {
            name: "Aimee Silvie Nana",
            role: "Conseillère",
            phone: "+243991768556",
            label: "+243 991 768 556"
        },
        {
            name: "Responsable livraison",
            role: "Livraison",
            phone: "+243899115285",
            label: "+243 899 115 285"
        },
        {
            name: "Traitement des commandes",
            role: "Commandes",
            phone: "+243849268413",
            label: "+243 849 268 413"
        }
    ];

    window.EDIGIT_SOCIAL_LINKS = {
        facebook: {
            label: "E-Digit Officiel",
            url: "https://www.facebook.com/EDigitOfficiel"
        },
        instagram: {
            label: "@e_digit_officiel",
            url: "https://www.instagram.com/e_digit_officiel/"
        }
    };

    window.EDIGIT_WHATSAPP_DEFAULT_MESSAGE = "Bonjour E-Digit Shop, je suis intéressé par vos produits. J'aimerais avoir plus d'informations.";

    // Public testimonials are loaded from the API after moderation and consent.

    window.BZZWORLD_MARKETS = [
        {
            id: "rdc",
            label: "RDC",
            country: "République démocratique du Congo",
            currency: "USD",
            currencyLabel: "USD"
        },
        {
            id: "afrique",
            label: "Afrique",
            country: "Afrique",
            currency: "XAF",
            currencyLabel: "FCFA"
        },
        {
            id: "sans-bzzworld",
            label: "Pays sans BZZWORLD",
            country: "Pays sans la societe BZZWORLD",
            currency: "XAF",
            currencyLabel: "FCFA"
        },
        {
            id: "europe",
            label: "Europe",
            country: "Europe",
            currency: "EUR",
            currencyLabel: "EUR"
        },
        {
            id: "usa",
            label: "USA",
            country: "Etats-Unis",
            currency: "USD",
            currencyLabel: "USD"
        }
    ];

    window.BZZWORLD_CATEGORIES = [
        { id: "nutrition", label: "Nutrition" },
        { id: "beauty", label: "Beauty" },
        { id: "living", label: "Living" },
        { id: "packs", label: "Packs" },
        { id: "formations", label: "Formations" },
        { id: "ebooks", label: "Ebooks" }
    ];

    window.BZZWORLD_PRODUCTS = [];
})();
