/* Bzzworld catalogue data.
   Country price sheets: 2026-06-19; USA updated from the sheet supplied on 2026-11-06. */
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

    window.BZZWORLD_PRODUCTS = [
        {
            id: "angel-moon",
            name: "Angel Moon",
            category: "beauty",
            badge: "Beauty",
            bv: 25,
            price: 65,
            prices: {
                rdc: 65,
                afrique: 37000,
                "sans-bzzworld": 45000,
                europe: 73,
                usa: 59
            },
            image: "img/products/angel-moon.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/angel-moon-af/",
            short: "Angel Moon, protections intimes BZZWORLD pensées pour le confort, l’aération et l’absorption au quotidien.",
            description: "Angel Moon réunit les protections intimes de la gamme Beauty BZZWORLD. La marque présente ses serviettes hygiéniques pour leur confort, leur aération et leur absorption. Selon la référence, vous pouvez choisir une serviette ou un protège-slip pour votre routine. Les matériaux et les tests mentionnés par BZZWORLD concernent des formats précis ; vérifiez donc le modèle proposé, sa taille, le nombre de pièces et les conseils d’utilisation indiqués sur l’emballage. Cette attention au format aide à choisir la protection qui correspond à vos habitudes.",
            highlights: [
                "25 BV",
                "Tarifs disponibles par pays",
                "Produit Beauty pour le confort intime"
            ],
            stock: "En stock"
        },
        {
            id: "alphavmax",
            name: "Alpha VMax",
            category: "nutrition",
            badge: "Nutrition",
            bv: 25,
            price: 65,
            prices: {
                rdc: 65,
                afrique: 37000,
                "sans-bzzworld": 45000,
                europe: 77,
                usa: 57
            },
            image: "img/products/alphavmax.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/alphavmax-af/",
            short: "Alpha VMax, complément alimentaire BZZWORLD pour hommes à base de cordyceps, ganoderma, baies de goji et pépins de raisin.",
            description: "Alpha VMax appartient à la gamme Nutrition BZZWORLD. Ce complément alimentaire destiné aux hommes réunit, selon la marque, du cordyceps, du ganoderma, des baies de goji et de l’extrait de pépins de raisin. Cette association d’ingrédients distingue Alpha VMax des autres références Nutrition du catalogue. La page officielle malaisienne présente un format en sachet à mélanger avec de l’eau. Vérifiez que votre conditionnement correspond à cette présentation et consultez l’étiquette du lot pour connaître la liste complète des ingrédients, la quantité par prise et les consignes d’utilisation.",
            highlights: [
                "25 BV",
                "Tarifs disponibles par pays",
                "Categorie Nutrition"
            ],
            stock: "En stock"
        },
        {
            id: "alphameta",
            name: "Alpha Meta",
            category: "nutrition",
            badge: "Nutrition",
            bv: 25,
            price: 65,
            prices: {
                rdc: 65,
                afrique: 37000,
                "sans-bzzworld": 45000,
                europe: 61,
                usa: 60
            },
            image: "img/products/alpha-meta.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/alphameta-af/",
            short: "Alpha Meta, aliment céréalier biologique BZZWORLD élaboré à partir de riz brun complet pour votre routine alimentaire.",
            description: "Alpha Meta est un aliment céréalier biologique de la gamme Nutrition BZZWORLD, élaboré à partir de riz brun complet. Le grain entier conserve le germe, le son et l’endosperme, comme le précise la présentation officielle. Cette préparation permet d’intégrer des céréales complètes à une routine alimentaire. La marque publie des indications de préparation pour différents marchés ; la portion et la quantité d’eau peuvent changer selon le conditionnement. Lisez l’étiquette du lot pour connaître les ingrédients complets, les allergènes éventuels, le mode de préparation et les conditions de conservation.",
            highlights: [
                "25 BV",
                "Tarifs disponibles par pays",
                "Produit Nutrition"
            ],
            stock: "En stock"
        },
        {
            id: "ezeno",
            name: "Ezeno",
            category: "beauty",
            badge: "Beauty",
            bv: 25,
            price: 65,
            prices: {
                rdc: 65,
                afrique: 38000,
                "sans-bzzworld": 45000
            },
            image: "img/products/dentifrice-ezeno.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/ezeno/",
            short: "Ezeno Herbal Essence, dentifrice BZZWORLD au ginseng et aux ingrédients végétaux pour l’hygiène bucco-dentaire.",
            description: "Ezeno Herbal Essence est un dentifrice de la gamme Beauty BZZWORLD présenté avec des ingrédients végétaux et un extrait de ginseng. Il trouve sa place dans une routine de brossage selon les consignes figurant sur son emballage. La page de la marque met en avant sa formule végétale ; pour connaître tous les ingrédients, le format du tube et les indications de conservation, consultez l’étiquette de la référence proposée. Ezeno s’adresse aux personnes qui recherchent un dentifrice au ginseng pour leur hygiène bucco-dentaire quotidienne.",
            highlights: [
                "25 BV",
                "Tarifs disponibles par pays",
                "Ginseng Tea Tree Toothpaste"
            ],
            stock: "En stock"
        },
        {
            id: "zenbru",
            name: "Cafe ZenBru",
            category: "nutrition",
            badge: "Nutrition",
            bv: 25,
            price: 45,
            prices: {
                rdc: 45
            },
            image: "img/products/cafe-zenbru.jpg",
            sourceUrl: "https://www.youtube.com/watch?v=qjLNhhUnRHI",
            short: "ZenBru, café au ginseng présenté par BZZWORLD Global dans sa vidéo produit officielle en français.",
            description: "ZenBru est le café au ginseng présenté par BZZWORLD Global dans une vidéo en français. Il complète les références Nutrition de la marque avec une boisson associant café et ginseng. Avant de choisir votre boîte, consultez l’étiquette pour connaître la composition complète, la présence éventuelle d’allergènes, la teneur en caféine et les conseils de préparation. Le format et les informations de consommation doivent correspondre au produit réellement proposé à la vente dans votre pays.",
            highlights: [
                "25 BV",
                "Prix RDC: 45 USD",
                "Cafe instantane Bzzworld"
            ],
            stock: "A confirmer"
        },
        {
            id: "wonderguard",
            name: "Wonderguard",
            category: "living",
            badge: "Living",
            bv: 25,
            price: 65,
            prices: {
                rdc: 65,
                afrique: 37000,
                "sans-bzzworld": 45000
            },
            image: "",
            sourceUrl: "https://www.facebook.com/BzzworldGlobalOfficial/videos/wonderguard/3369708693316389/",
            short: "Solution desinfectante Bzzworld.",
            description: "Wonderguard est une solution desinfectante de la gamme Bzzworld. Consulte la source officielle pour les caracteristiques et les conseils d'utilisation.",
            highlights: [
                "25 BV",
                "Tarifs disponibles par pays",
                "Produit Living"
            ],
            stock: "En stock"
        },
        {
            id: "minoseed",
            name: "Minoseed",
            category: "beauty",
            badge: "Beauty",
            bv: 25,
            price: 65,
            prices: {
                rdc: 65,
                afrique: 38000,
                "sans-bzzworld": 45000,
                usa: 57
            },
            image: "img/products/savon-minoseed.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/minoseed/",
            short: "Minoseed, barre nettoyante BZZWORLD au ginseng, à l’huile de coco et à l’extrait de Sophora flavescens.",
            description: "Minoseed est une barre nettoyante de la gamme Beauty BZZWORLD. Sa formule présentée par la marque associe essence de ginseng, huile de noix de coco, extrait de Sophora flavescens et particules de feuilles d’or. La barre s’inscrit dans une routine de nettoyage de la peau, avec un format solide pratique à manipuler. Pour préciser son usage, la zone d’application et la fréquence recommandée, référez-vous aux indications portées sur l’emballage du lot. Vérifiez aussi la liste complète des ingrédients si vous avez des préférences ou sensibilités particulières.",
            highlights: [
                "25 BV",
                "Tarifs disponibles par pays",
                "Gentle Cleansing Bar"
            ],
            stock: "En stock"
        },
        {
            id: "evador",
            name: "Evador",
            category: "beauty",
            badge: "Beauty",
            bv: 50,
            price: 100,
            prices: {
                rdc: 100
            },
            image: "img/products/evador.jpg",
            sourceUrl: "https://angelmoon.us/products/evador-perfume",
            short: "Parfum Evador de la gamme Bzzworld.",
            description: "Evador est un parfum de la gamme Bzzworld, reference dans la grille de prix RDC.",
            highlights: [
                "50 BV",
                "Prix d'achat RDC: 100 USD",
                "Produit Beauty"
            ],
            stock: "En stock"
        },
        {
            id: "alphaspin-straw",
            name: "AlphaSpin Straw",
            category: "living",
            badge: "Living",
            bv: 100,
            price: 220,
            prices: {
                rdc: 220,
                afrique: 128000,
                "sans-bzzworld": 145000,
                europe: 233,
                usa: 199
            },
            image: "img/products/alphaspin-straw.jpg",
            sourceUrl: "https://www.youtube.com/watch?v=zs5npaC7t04",
            short: "Paille AlphaSpin dans son coffret Bzzworld.",
            description: "AlphaSpin Straw est présenté dans la gamme Living Bzzworld. Les tarifs varient selon le pays sélectionné.",
            highlights: [
                "100 BV",
                "Produit Living",
                "Tarifs disponibles par pays"
            ],
            stock: "Sur commande"
        },
        {
            id: "ismart-s3-pillow",
            name: "iSMART S3 Pillow",
            category: "living",
            badge: "Living",
            bv: 100,
            price: 240,
            prices: {
                rdc: 240,
                afrique: 145000,
                "sans-bzzworld": 175000,
                usa: 230
            },
            image: "img/products/ismart-s3-pillow.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/ismarts3/",
            short: "Oreiller iSMART S3 Zero Gravity à conception double face.",
            description: "L’oreiller iSMART S3 Zero Gravity est présenté par BZZWORLD avec deux faces : un gel fonctionnel d’un côté et une fibre à ions négatifs de l’autre. Sa surface souple et résiliente est conçue pour épouser la courbe de la tête, du cou et des épaules. Retrouvez les conditions de disponibilité et d’entretien avant de commander.",
            highlights: [
                "100 BV",
                "Tarifs disponibles par pays",
                "Produit Living"
            ],
            stock: "Sur commande"
        },
        {
            id: "alphaspin",
            name: "AlphaSpin Ultra",
            category: "living",
            badge: "Living",
            bv: 300,
            price: 700,
            prices: {
                rdc: 700,
                afrique: 410000,
                "sans-bzzworld": 445000,
                europe: 691,
                usa: 639
            },
            image: "img/products/alphaspin-ultra.jpg",
            sourceUrl: "https://www.bwsmartlab.com/alphaspinultra",
            short: "AlphaSpin Ultra, accessoire de la gamme Smart Lab Living BZZWORLD.",
            description: "AlphaSpin Ultra est référencé par BZZWORLD dans sa gamme Smart Lab Living. Cette fiche permet de reconnaître la référence dans le catalogue et de comparer l’offre proposée avec la documentation officielle. Avant de commander, vérifiez le modèle exact, le contenu fourni, les caractéristiques matérielles, les consignes d’utilisation et la disponibilité dans votre pays.",
            highlights: [
                "300 BV",
                "Gamme Living",
                "Tarifs disponibles par pays",
                "Documentation et précautions du fabricant à consulter"
            ],
            stock: "Sur commande"
        },
        {
            id: "ismart-s3",
            name: "iSMART S3",
            category: "living",
            badge: "Living",
            bv: 600,
            price: 1460,
            prices: {
                rdc: 1460,
                afrique: 915000,
                "sans-bzzworld": 1100000,
                usa: 1480
            },
            image: "img/products/ismart-s3.jpg",
            sourceUrl: "https://www.bzzworld.com/fr_af/products/ismarts3/",
            short: "Système de couchage iSMART S3 avec tissu rafraîchissant SMART BREEZE.",
            description: "iSMART S3 est le système de couchage présenté par BZZWORLD dans sa gamme Living. Son matelas associe un tissu fonctionnel effet « soie de glace » à une structure composite de six couches. La technologie SMART BREEZE met l’accent sur une sensation de fraîcheur et le confort pendant le repos. Demandez les caractéristiques et la disponibilité du modèle proposé avant commande.",
            highlights: [
                "600 BV",
                "Tarifs disponibles par pays",
                "Produit Living premium"
            ],
            stock: "Sur commande"
        },
        {
            id: "alpha-blossom",
            name: "Alpha Blossom",
            category: "nutrition",
            badge: "Nutrition",
            bv: 25,
            price: null,
            prices: {
                usa: 57
            },
            priceLabel: "A confirmer",
            image: "",
            sourceUrl: "https://www.bzzworld.com/en_my/products/alphablossom/",
            short: "Alpha Blossom, comprimés à croquer BZZWORLD formulés avec des algues vertes et rouges.",
            description: "Alpha Blossom est un produit de la gamme Nutrition BZZWORLD sous forme de comprimés à croquer. Sa page officielle malaisienne présente une formule contenant 28 % d’algues vertes et 20 % d’algues rouges. Ce format permet de reconnaître facilement la référence au sein du catalogue Nutrition. Les consignes de prise affichées sur cette page concernent le marché malaisien ; consultez l’emballage du produit disponible dans votre pays pour la portion, la liste complète des ingrédients et les précautions. Vérifiez également la disponibilité locale avant de commander cette référence.",
            highlights: [
                "25 BV",
                "Tarif USA disponible",
                "Produit Nutrition"
            ],
            stock: "A confirmer"
        },
        {
            id: "pack-silver",
            name: "Pack Silver",
            category: "packs",
            badge: "Pack",
            bv: 50,
            price: null,
            priceLabel: "Sur devis",
            image: "img/products/pack-silver.jpg",
            sourceUrl: "https://dist.bzzworld.com/",
            short: "Pack commercial Silver.",
            description: "Pack Silver Bzzworld reference a 50 BV. Le prix d'achat du pack doit etre confirme avant paiement.",
            highlights: [
                "50 BV",
                "Prix du pack a confirmer",
                "Pack commercial"
            ],
            stock: "A confirmer"
        },
        {
            id: "pack-platinum",
            name: "Pack Platinum",
            category: "packs",
            badge: "Pack",
            bv: 600,
            price: null,
            priceLabel: "Sur devis",
            image: "img/products/pack-platinum.jpg",
            sourceUrl: "https://dist.bzzworld.com/",
            short: "Pack commercial Platinum.",
            description: "Pack Platinum Bzzworld reference a 600 BV. Le prix d'achat du pack doit etre confirme avant paiement.",
            highlights: [
                "600 BV",
                "Prix du pack a confirmer",
                "Pack commercial"
            ],
            stock: "A confirmer"
        },
        {
            id: "pack-diamond",
            name: "Pack Diamond",
            category: "packs",
            badge: "Pack",
            bv: 900,
            price: null,
            priceLabel: "Sur devis",
            image: "img/products/pack-diamond.jpg",
            sourceUrl: "https://dist.bzzworld.com/",
            short: "Pack commercial Diamond.",
            description: "Pack Diamond Bzzworld reference a 900 BV. Le prix d'achat du pack doit etre confirme avant paiement.",
            highlights: [
                "900 BV",
                "Prix du pack a confirmer",
                "Pack commercial"
            ],
            stock: "A confirmer"
        },
        {
            id: "diamond-force",
            name: "Diamond Force",
            category: "packs",
            badge: "Pack",
            bv: 1200,
            price: null,
            priceLabel: "Sur devis",
            image: "img/products/diamond-force.jpg",
            sourceUrl: "https://dist.bzzworld.com/",
            short: "Pack commercial Diamond Force.",
            description: "Diamond Force Bzzworld est reference a 1200 BV. Le prix d'achat du pack doit etre confirme avant paiement.",
            highlights: [
                "1200 BV",
                "Prix du pack a confirmer",
                "Pack commercial"
            ],
            stock: "A confirmer"
        },
        {
            id: "formation-produits-bzzworld",
            name: "Formation Produits Bzzworld",
            category: "formations",
            badge: "Formation",
            bv: 0,
            price: 15,
            prices: {
                rdc: 15
            },
            image: "img/formations/formation-produits-bzzworld.webp",
            sourceUrl: "./consultation.php",
            short: "Formation produits Bzzworld : comprendre les gammes, vérifier les informations officielles et orienter chaque client avec prudence.",
            description: "Cette formation s’adresse aux personnes qui souhaitent présenter les produits Bzzworld avec clarté. Elle met l’accent sur l’identification des gammes, la lecture des informations fournies par la marque et l’écoute des besoins du client. Avant de conseiller une référence, vérifiez sa composition, son mode d’emploi et ses précautions sur sa fiche officielle. Les produits de bien-être ne remplacent pas un avis médical ; aucune efficacité thérapeutique ne doit être promise.",
            highlights: [
                "Formation",
                "Prix RDC: 15 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Inscriptions ouvertes"
        },
        {
            id: "formation-vente-en-ligne",
            name: "Formation Vente en ligne",
            category: "formations",
            badge: "Formation",
            bv: 0,
            price: 25,
            prices: {
                rdc: 25
            },
            image: "img/formations/formation-vente-en-ligne.webp",
            sourceUrl: "./consultation.php",
            short: "Formation vente en ligne : présenter ses offres, répondre aux clients et organiser ses commandes sur les canaux numériques.",
            description: "La vente en ligne commence par une offre compréhensible, des visuels fidèles et des conditions d’achat faciles à trouver. Cette formation propose un cadre pour présenter un produit sur WhatsApp Business et les réseaux sociaux, répondre aux questions, suivre les demandes et confirmer chaque commande. Elle aide aussi à distinguer la découverte d’un produit, l’échange avec un prospect et le suivi après la vente, sans promettre de chiffre d’affaires.",
            highlights: [
                "Formation",
                "Prix RDC: 25 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Inscriptions ouvertes"
        },
        {
            id: "formation-business-reseau",
            name: "Formation Business & Réseau",
            category: "formations",
            badge: "Formation",
            bv: 0,
            price: 30,
            prices: {
                rdc: 30
            },
            image: "img/formations/formation-business-reseau.webp",
            sourceUrl: "./consultation.php",
            short: "Formation business et réseau : organiser son activité, suivre ses contacts et examiner les conditions commerciales avant de s’engager.",
            description: "Cette formation porte sur l’organisation d’une activité commerciale et le suivi des relations professionnelles. Elle invite à clarifier les coûts, les règles du réseau, les obligations et les conditions de rémunération avant toute décision. Une méthode de suivi des contacts peut aider à mieux planifier les échanges et à documenter les ventes réelles. Aucun revenu, commission ou résultat commercial n’est garanti ; les conditions applicables doivent être examinées séparément.",
            highlights: [
                "Formation",
                "Prix RDC: 30 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Inscriptions ouvertes"
        },
        {
            id: "formation-communication-digitale",
            name: "Formation Communication Digitale",
            category: "formations",
            badge: "Formation",
            bv: 0,
            price: 35,
            prices: {
                rdc: 35
            },
            image: "img/formations/formation-communication-digitale.webp",
            sourceUrl: "./consultation.php",
            short: "Formation communication digitale : définir son message, planifier ses contenus et mesurer la réponse de son audience.",
            description: "Cette formation aide à construire une présence numérique cohérente autour d’un public, d’un message et d’objectifs précis. Les sujets essentiels sont le choix des formats, la préparation d’un calendrier de publication, la qualité des visuels et le dialogue avec la communauté. L’analyse des interactions permet ensuite d’ajuster les contenus selon ce qui intéresse réellement les visiteurs. Une communication régulière peut améliorer la lisibilité d’une activité, sans garantir sa visibilité.",
            highlights: [
                "Formation",
                "Prix RDC: 35 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Inscriptions ouvertes"
        },
        {
            id: "ebook-createur-01-fondamentaux",
            name: "Les fondamentaux du créateur de contenu",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-01.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Les fondamentaux du créateur de contenu : choisir son thème, connaître son public et construire une ligne éditoriale claire.",
            description: "Ce guide s’adresse aux personnes qui débutent dans la création de contenu et veulent avancer avec une méthode simple. Il aborde la définition d’un sujet, l’identification du public visé et la cohérence entre les idées, le ton et les formats publiés. L’objectif est de préparer des contenus utiles et reconnaissables, puis d’observer les réactions du public pour progresser. La qualité d’une publication dépend aussi de sa clarté et de son authenticité.",
            highlights: ["Ebook PDF", "Guide pratique illustré", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-02-prise-vue",
            name: "Prise de vue photo et vidéo",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-02.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Prise de vue photo et vidéo : améliorer le cadrage, la lumière et le son pour des contenus plus lisibles.",
            description: "De bonnes images commencent par un sujet bien placé, une lumière adaptée et un cadre qui évite les distractions. Ce guide introduit les bases de la prise de vue photo et vidéo avec un téléphone ou une caméra : stabilité, composition, exposition et attention portée au son. Il s’adresse aux créateurs qui veulent rendre leurs contenus plus agréables à regarder avant même le montage, sans exiger un équipement coûteux.",
            highlights: ["Ebook PDF", "Photo et vidéo", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-03-montage-video",
            name: "Montage vidéo et post-production",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-03.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Montage vidéo et post-production : sélectionner les séquences, soigner le rythme et préparer une vidéo adaptée à sa diffusion.",
            description: "Ce guide présente le montage comme une étape de sélection et de mise en ordre des images. Il aide à réfléchir au début d’une vidéo, aux coupes, aux transitions utiles et à la place du son. La post-production sert aussi à vérifier la lisibilité des textes, l’équilibre de l’image et le format final. Une vidéo claire garde uniquement les séquences qui servent son message et respecte les contraintes du canal de publication choisi.",
            highlights: ["Ebook PDF", "Post-production", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-04-materiel-outils",
            name: "Matériel et outils de développement",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-04.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Matériel et outils de création : choisir l’équipement utile, organiser ses fichiers et préserver la fiabilité de son travail.",
            description: "Créer du contenu ne demande pas toujours le matériel le plus cher. Ce guide aide à distinguer les outils indispensables des achats à reporter selon son budget et ses usages. Téléphone ou caméra, micro, éclairage, stockage et logiciels ont chacun une fonction précise. Il invite aussi à tester son équipement avant une séance, à classer ses fichiers et à prévoir des sauvegardes. Un kit simple et maîtrisé facilite souvent un travail plus régulier.",
            highlights: ["Ebook PDF", "Matériel de création", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-05-espace-creation",
            name: "Concevoir son espace de création",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-05.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Concevoir son espace de création : aménager un lieu pratique pour filmer, enregistrer et travailler avec son matériel.",
            description: "Ce guide s’intéresse à l’aménagement d’un espace de création, fixe ou mobile. La lumière, le bruit ambiant, l’arrière-plan et la circulation autour du matériel influencent directement les conditions de travail. Il propose de réfléchir à l’emplacement des prises, au rangement des accessoires et à la possibilité de réinstaller rapidement son dispositif. Même une petite pièce peut devenir plus fonctionnelle avec une organisation adaptée à ses contenus et à son budget.",
            highlights: ["Ebook PDF", "Studio de création", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-06-community-management",
            name: "Community Management",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-06.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Community Management : planifier ses publications, répondre avec soin et suivre les échanges avec sa communauté.",
            description: "Le community management consiste à entretenir une relation suivie avec les personnes qui consultent une page ou une marque. Ce guide introduit la préparation des publications, la réponse aux messages, la modération des commentaires et l’observation des questions fréquentes. Il encourage un ton cohérent et des réponses utiles, y compris lorsque le retour est critique. Mesurer les interactions aide à comprendre quels contenus suscitent une conversation réelle plutôt qu’une simple impression passagère.",
            highlights: ["Ebook PDF", "Community Management", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-07-reseaux-sociaux",
            name: "Utiliser les réseaux sociaux",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-07.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Utiliser les réseaux sociaux : adapter ses idées aux formats de chaque plateforme et dialoguer avec son public.",
            description: "Une même idée ne se présente pas forcément de la même manière dans une publication, une vidéo courte ou un direct. Ce guide aide à choisir le format selon le message et le public visé, à rédiger un texte compréhensible et à préparer des visuels adaptés à la lecture sur mobile. Il rappelle aussi l’importance de répondre aux échanges et de consulter les statistiques disponibles. Les pratiques doivent évoluer avec les règles propres à chaque plateforme.",
            highlights: ["Ebook PDF", "Réseaux sociaux", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-08-sponsoring-monetisation",
            name: "Sponsoring et monétisation",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-08.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Sponsoring et monétisation : comprendre les partenariats, les critères des plateformes et la transparence publicitaire.",
            description: "Ce guide aborde les différentes questions à examiner avant de chercher à monétiser un contenu : audience réelle, conditions d’accès aux programmes, proposition faite aux marques et obligations de transparence. Un partenariat doit être cohérent avec la ligne éditoriale et clairement signalé au public. Les critères de monétisation varient selon la plateforme, le pays et la période ; il faut vérifier les règles en vigueur. Aucun revenu ni partenariat n’est garanti.",
            highlights: ["Ebook PDF", "Monétisation", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-09-competences-plateformes",
            name: "Compétences encouragées par les plateformes",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-09.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Compétences des plateformes : créer des contenus originaux, lire les statistiques et améliorer ses publications.",
            description: "Publier sur une plateforme demande plus que de répéter un format populaire. Ce guide met l’accent sur des compétences durables : comprendre son public, produire un contenu original, choisir une présentation claire et analyser les données accessibles. Les vues, le temps de visionnage et les interactions peuvent aider à repérer ce qui fonctionne, sans expliquer à eux seuls la valeur d’un contenu. L’objectif est d’apprendre, de tester et d’améliorer progressivement ses publications.",
            highlights: ["Ebook PDF", "Analyse de contenu", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-10-licences-credibilite",
            name: "Licences et crédibilité d’une page",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-10.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Licences et crédibilité d’une page : vérifier les droits d’usage des contenus et présenter des informations fiables.",
            description: "Une page crédible publie des informations vérifiables et respecte les droits attachés aux images, musiques, textes et vidéos qu’elle utilise. Ce guide introduit la différence entre créer un contenu, obtenir une autorisation et réutiliser une œuvre sous licence. Il invite à lire les conditions applicables, à mentionner les auteurs lorsque c’est requis et à éviter les témoignages ou promesses impossibles à prouver. La transparence aide le public à comprendre qui parle et sur quelles bases.",
            highlights: ["Ebook PDF", "Droits et crédibilité", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-11-boutique-ecommerce",
            name: "Monter une boutique e-commerce",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-11.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Monter une boutique e-commerce : organiser son catalogue, clarifier les commandes et préparer la livraison des produits.",
            description: "Ce guide s’adresse aux personnes qui envisagent une boutique en ligne et veulent comprendre les étapes d’une vente. Il aborde la présentation des produits, les prix, la disponibilité, le panier, la confirmation des commandes et le suivi de la livraison. Une boutique utile explique aussi ses coordonnées et ses conditions commerciales de façon accessible. Les choix techniques et les modes de paiement doivent être adaptés au marché et vérifiés avant leur mise en place.",
            highlights: ["Ebook PDF", "E-commerce", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-createur-12-acheter-vendre-edigit",
            name: "Acheter et vendre en ligne, cas E-Digit Shop",
            category: "ebooks",
            badge: "Ebook",
            bv: 0,
            price: 5,
            prices: { rdc: 5 },
            priceLabel: "5 USD",
            image: "img/ebooks/edigit-module-12.webp",
            sourceUrl: "./livres-ebooks.php",
            short: "Acheter et vendre en ligne avec le cas E-Digit Shop : vérifier une offre, confirmer une commande et suivre son traitement.",
            description: "À partir du cas E-Digit Shop, ce guide aide à comprendre le parcours d’une commande en ligne, de la consultation d’une fiche produit au suivi après achat. Côté client, les informations à vérifier sont notamment la description, le prix, la disponibilité et les conditions de livraison. Côté vendeur, une confirmation claire et une trace de l’échange facilitent le traitement de la demande. Ce cas sert d’exemple pratique, sans promettre que chaque vente suivra le même déroulement.",
            highlights: ["Ebook PDF", "Cas E-Digit Shop", "Prix RDC: 5 USD"],
            stock: "Disponible"
        },
        {
            id: "ebook-guide-vente-en-ligne",
            name: "Ebook - Guide pratique de la vente en ligne",
            category: "formations",
            badge: "Ebook",
            bv: 0,
            price: 10,
            prices: {
                rdc: 10
            },
            image: "img/formations/formation-vente-en-ligne.webp",
            sourceUrl: "./consultation.php",
            short: "Guide pratique de la vente en ligne : présenter ses produits, échanger avec les prospects et suivre ses commandes.",
            description: "Ce guide accompagne les premières étapes d’une activité de vente en ligne. Une fiche produit lisible, des photos fidèles et des prix clairs aident les clients à comprendre l’offre. Les réseaux sociaux et WhatsApp Business peuvent ensuite faciliter la découverte des produits et les échanges, à condition de répondre aux questions sans pression. Le suivi des demandes, des confirmations et des livraisons contribue à une expérience plus organisée. Les résultats commerciaux dépendent de nombreux facteurs.",
            highlights: [
                "Ebook PDF",
                "Prix RDC: 10 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Disponible"
        },
        {
            id: "ebook-manuel-bzzworld",
            name: "Ebook - Manuel d'accompagnement Bzzworld",
            category: "formations",
            badge: "Ebook",
            bv: 0,
            price: 8,
            prices: {
                rdc: 8
            },
            image: "img/formations/formation-produits-bzzworld.webp",
            sourceUrl: "./consultation.php",
            short: "Manuel d’accompagnement Bzzworld : répondre aux questions clients en s’appuyant sur les fiches officielles des produits.",
            description: "Ce support E-Digit est destiné aux échanges avec des clients intéressés par les produits Bzzworld. Il encourage à identifier précisément la référence demandée, à consulter la documentation officielle et à distinguer les informations vérifiées des impressions personnelles. Une réponse utile précise le mode d’emploi et les précautions lorsqu’ils figurent sur la fiche du produit concerné. Ce manuel ne doit pas être présenté comme une publication officielle de Bzzworld ni comme un conseil médical.",
            highlights: [
                "Ebook PDF",
                "Prix RDC: 8 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Disponible"
        },
        {
            id: "ebook-carnet-suivi-business",
            name: "PDF - Carnet de suivi business",
            category: "formations",
            badge: "PDF",
            bv: 0,
            price: 5,
            prices: {
                rdc: 5
            },
            image: "img/formations/formation-business-reseau.webp",
            sourceUrl: "./consultation.php",
            short: "Carnet de suivi business : noter ses contacts, ses rendez-vous, ses commandes et les actions à effectuer.",
            description: "Ce PDF est pensé comme un outil d’organisation pour une petite activité commerciale. Il aide à garder une trace des échanges avec les prospects, des rendez-vous prévus et des commandes à suivre. Consigner les prochaines actions évite de perdre une demande et permet de mieux voir le travail réellement accompli. Les informations personnelles inscrites dans un tel carnet doivent être conservées avec soin. Cet outil facilite le suivi ; il ne garantit ni vente ni revenu.",
            highlights: [
                "PDF imprimable",
                "Prix RDC: 5 USD",
                "Commande via panier E-Digit"
            ],
            stock: "Disponible"
        }
    ];
})();
