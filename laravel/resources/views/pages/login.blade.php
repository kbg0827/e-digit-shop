<?php ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Connectez-vous a votre compte client E-Digit shop.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./login.php">

    @include('partials.favicon')

    <title>Connexion | E-Digit shop</title>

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

<body class="auth-page auth-page--login">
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
                        <span>Connexion</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <section class="account-wrap auth-login-wrap">
        <div class="container">
            <div class="auth-shell">
                <aside class="auth-hero-panel">
                    <div class="auth-brand">
                        <img src="img/brand/e-digit-logo-wide.png" alt="E-Digit Shop">
                    </div>
                    <span class="bzz-kicker">Espace client E-Digit</span>
                    <h1>Connectez-vous a votre compte</h1>
                    <p>Retrouvez vos commandes, vos favoris, le suivi WhatsApp et vos informations client dans un espace simple et sécurisé.</p>
                    <div class="auth-benefits">
                        <span><i class="fa fa-shopping-bag"></i> Mes commandes</span>
                        <span><i class="fa fa-whatsapp"></i> Support rapide</span>
                        <span><i class="fa fa-heart-o"></i> Mes favoris</span>
                    </div>
                </aside>

                <div class="auth-card account-card">
                    <span class="auth-eyebrow">Connexion securisee</span>
                    <h1 class="account-title">Bienvenue</h1>
                    <p class="auth-intro">Entrez vos identifiants pour acceder a votre espace client E-Digit Shop.</p>
                    <form id="login-form" class="auth-form">
                        <div class="auth-field-group">
                            <div class="checkout__form__input">
                                <label for="login-email">Email <span>*</span></label>
                                <input type="email" id="login-email" autocomplete="email" placeholder="vous@email.com" required />
                            </div>
                            <div class="checkout__form__input">
                                <label for="login-password">Mot de passe <span>*</span></label>
                                <input type="password" id="login-password" autocomplete="current-password" placeholder="Votre mot de passe" required />
                            </div>
                        </div>
                        <button type="submit" class="site-btn auth-submit"><i class="fa fa-lock"></i> Se connecter</button>
                        <a href="./register.php" class="auth-secondary-action">Creer un compte client</a>
                    </form>
                    <div id="account-msg" class="account-msg"></div>
                    <div class="auth-help">
                        <strong>Besoin d'aide ?</strong>
                        <a href="https://wa.me/243849268413" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i> Contacter le support WhatsApp</a>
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
