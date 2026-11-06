<?php require_once __DIR__ . '/includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => 'Contact E-Digit Shop | Commandes, formations et consultations',
        'description' => 'Contactez E-Digit Shop pour vos commandes, formations digitales, consultations, livres, eBooks et accompagnement business en RDC.',
        'keywords' => 'contact E-Digit Shop, commande RDC, WhatsApp Kinshasa, formations digitales RDC, consultation Kinshasa, boutique en ligne RDC',
        'path' => 'contact',
        'structuredData' => [
            edigit_breadcrumb_schema([
                'Accueil' => '/',
                'Contact' => 'contact',
            ]),
            [
                '@context' => 'https://schema.org',
                '@type' => 'ContactPage',
                'name' => 'Contact E-Digit Shop',
                'url' => edigit_url('contact'),
                'about' => [
                    '@id' => edigit_url('/') . '#organization',
                ],
            ],
        ],
    ]); ?>

    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui-1.14.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup-1.2.0.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261106-promotions1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>

<body>
    <div id="preloder"><div class="loader"></div></div>

    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>

    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li><a href="./consultation.php">Formation &amp; Consultation</a></li><li><a href="./a-propos.php">À propos</a></li><li class="active"><a href="./contact.php">Contact</a></li></ul></nav></div>
                <div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>

    <div class="breadcrumb-option">
        <div class="container"><div class="row"><div class="col-lg-12"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span>Contact</span></div></div></div></div>
    </div>

    <section class="contact spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 col-md-6">
                    <div class="contact__content">
                        <div class="contact__address">
                            <h1>Contactez E-Digit Shop</h1>
                            <p>Besoin de commander, demander une formation, acheter un eBook ou prendre rendez-vous ? Écrivez-nous directement.</p>
                            <ul>
                                <li>
                                    <h2><i class="fa fa-map-marker"></i> Adresse</h2>
                                    <p>Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français, Kinshasa, République démocratique du Congo</p>
                                </li>
                                <li>
                                    <h2><i class="fa fa-whatsapp"></i> WhatsApp</h2>
                                    <p><a href="https://wa.me/243849268413" target="_blank" rel="noopener">+243 849 268 413</a></p>
                                </li>
                                <li>
                                    <h2><i class="fa fa-envelope-o"></i> Email</h2>
                                    <p><a href="mailto:centreeaide@gmail.com">centreeaide@gmail.com</a></p>
                                </li>
                                <li>
                                    <h2><i class="fa fa-clock-o"></i> Horaires</h2>
                                    <p>Réponse selon disponibilité. Les horaires définitifs peuvent être ajoutés depuis l’administration du site.</p>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <div class="contact__form">
                        <h2>Envoyer un message</h2>
                        <form id="bzz-contact-form" action="./contact.php">
                            <input name="name" type="text" placeholder="Nom complet" required>
                            <input name="email" type="email" placeholder="Email">
                            <input name="phone" type="text" placeholder="Téléphone / WhatsApp" required>
                            <textarea name="message" placeholder="Expliquez votre demande : commande, formation, consultation, livre ou eBook." required></textarea>
                            <label class="bzz-legal-consent" for="contact-legal"><input id="contact-legal" name="legalAccepted" type="checkbox" value="1" required><span>J’accepte la <a href="./confidentialite.php" target="_blank">politique de confidentialité</a>.</span></label>
                            <button type="submit" class="site-btn">Envoyer le message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer"></footer>

    <div class="search-model"><div class="h-100 d-flex align-items-center justify-content-center"><div class="search-close-switch">+</div><form class="search-model-form"><input type="text" id="search-input" placeholder="Rechercher..."></form></div></div>

    <script src="js/jquery-3.7.1.min.js"></script>
    <script src="js/bootstrap-4.6.2.bundle.min.js"></script>
    <script src="js/jquery.magnific-popup-1.2.0.min.js"></script>
    <script src="js/jquery-ui-1.14.2.min.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/jquery.countdown.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/jquery.nicescroll.min.js"></script>
    <script src="js/bzzworld-products.js?v=20261106-promotions1"></script>
    <script src="js/edigit-api.js?v=20260928-security1"></script>
    <script src="js/bzzworld-store.js?v=20261106-promotions1"></script>
    <script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
