<?php ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Creez votre compte client E-Digit shop pour suivre vos commandes.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./register.php">

    @include('partials.favicon')

    <title>Inscription | E-Digit shop</title>

    <!-- Google Font -->
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">

    <link rel="stylesheet" href="css/jquery-ui-1.14.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup-1.2.0.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">

    @include('partials.store-styles')

    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body class="auth-page auth-page--register">
    <div id="preloder">
        <div class="loader"></div>
    </div>

    @include('partials.store-header')

    <div class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__links">
                        <a href="./"><i class="fa fa-home"></i> Accueil</a>
                        <span>Inscription</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <section class="account-wrap auth-login-wrap auth-register-wrap">
        <div class="container">
            <div class="auth-shell auth-register-shell">
                <aside class="auth-hero-panel">
                    <div class="auth-brand">
                        <img src="img/brand/e-digit-logo-wide.png" alt="E-Digit Shop">
                    </div>
                    <span class="bzz-kicker">Nouveau client</span>
                    <h1>Creer votre compte E-Digit Shop</h1>
                    <p>Un compte client vous permet de commander plus vite, suivre vos achats, retrouver vos informations et contacter le support WhatsApp facilement.</p>
                    <div class="auth-benefits">
                        <span><i class="fa fa-check-circle"></i> Commande rapide</span>
                        <span><i class="fa fa-map-marker"></i> Adresse sauvegardee</span>
                        <span><i class="fa fa-whatsapp"></i> Suivi WhatsApp</span>
                    </div>
                </aside>

                <div class="auth-card auth-register-card account-card">
                    <span class="auth-eyebrow">Inscription client</span>
                    <h1 class="account-title">Creer un compte</h1>
                    <p class="auth-intro">Renseignez vos informations pour ouvrir votre espace client E-Digit Shop.</p>
                    <form id="register-form" class="auth-form auth-register-form">
                        <div class="auth-form-grid">
                            <div class="checkout__form__input">
                                <label for="reg-firstName">Nom <span>*</span></label>
                                <input type="text" id="reg-firstName" autocomplete="family-name" placeholder="Votre nom" required />
                            </div>
                            <div class="checkout__form__input">
                                <label for="reg-lastName">Post-nom</label>
                                <input type="text" id="reg-lastName" autocomplete="given-name" placeholder="Post-nom" />
                            </div>
                            <div class="checkout__form__input">
                                <label for="reg-email">Email <span>*</span></label>
                                <input type="email" id="reg-email" autocomplete="email" placeholder="vous@email.com" required />
                            </div>
                            <div class="checkout__form__input">
                                <label for="reg-phone">Telephone / WhatsApp <span>*</span></label>
                                <input type="text" id="reg-phone" autocomplete="tel" placeholder="+243 ..." required />
                            </div>
                            <div class="checkout__form__input auth-full-field">
                                <label for="reg-address1">Adresse <span>*</span></label>
                                <input type="text" id="reg-address1" autocomplete="street-address" placeholder="Avenue, quartier, commune" required />
                            </div>
                            <div class="checkout__form__input">
                                <label for="reg-country">Pays <span>*</span></label>
                                <select id="reg-country" required></select>
                            </div>
                            <div class="checkout__form__input auth-city-field">
                                <label for="reg-city-select">Ville <span>*</span></label>
                                <select id="reg-city-select"></select>
                                <label class="sr-only" for="reg-city">Ville a saisir</label>
                                <input type="text" id="reg-city" placeholder="Saisir la ville" />
                            </div>
                            <div class="checkout__form__input auth-full-field">
                                <label for="reg-password">Mot de passe <span>*</span></label>
                                <input type="password" id="reg-password" minlength="10" autocomplete="new-password" placeholder="10 caracteres minimum" required />
                            </div>
                        </div>
                        <label class="bzz-legal-consent auth-legal-consent" for="reg-legal">
                            <input type="checkbox" id="reg-legal" required>
                            <span>J'accepte les <a href="./conditions-vente" target="_blank">conditions de vente</a> et la <a href="./confidentialite" target="_blank">politique de confidentialite</a>.</span>
                        </label>
                        <div class="auth-actions">
                            <button type="submit" class="site-btn auth-submit"><i class="fa fa-user-plus"></i> Creer mon compte</button>
                            <a href="./login.php" class="auth-secondary-action">J'ai deja un compte</a>
                        </div>
                    </form>
                    <div id="account-msg" class="account-msg"></div>
                    <div class="auth-help">
                        <strong>Besoin d'aide pour l'inscription ?</strong>
                        <a href="https://wa.me/243849268413" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i> Contacter E-Digit Shop</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="instagram">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-1.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./boutique">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-2.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./boutique">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-3.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./boutique">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-4.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./boutique">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-5.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./boutique">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-6.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./boutique">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.store-footer')

    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form">
                <input type="text" id="search-input" placeholder="Rechercher un produit, une formation ou un ebook...">
            </form>
        </div>
    </div>

    <script src="js/jquery-3.7.1.min.js"></script>
    <script src="js/bootstrap-4.6.2.bundle.min.js"></script>
    <script src="js/jquery.magnific-popup-1.2.0.min.js"></script>
    <script src="js/jquery-ui-1.14.2.min.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/jquery.countdown.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/jquery.nicescroll.min.js"></script>
    <script src="js/bzzworld-products.js?v=20261108-world1"></script>
    <script src="js/edigit-api.js?v=20260929-laravel1"></script>
    <script src="js/bzzworld-store.js?v=1.7.7"></script>
    <script src="js/edigit-account.js?v=20261108-world1"></script>
    <script src="js/main.js?v=1.7.7"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
