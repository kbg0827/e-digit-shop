<?php ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Consultez votre profil, vos commandes et votre activité client E-Digit shop.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./account.php">

    @include('partials.favicon')

    <title>Compte client | E-Digit shop</title>

    <!-- Google Font -->
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">

    <link rel="stylesheet" href="css/jquery-ui-1.14.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup-1.2.0.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">

    @include('partials.store-styles')

    <style>
        .account-wrap { padding: 60px 0; }
        .account-card { background: #fff; border: 1px solid #eee; padding: 24px; margin-bottom: 24px; }
        .account-title { font-size: 22px; margin-bottom: 18px; font-weight: 700; }
        .account-msg { margin-top: 12px; font-weight: 600; }
        .account-msg.error { color: #d93025; }
        .account-msg.success { color: #188038; }
        .order-item { border: 1px solid #eee; padding: 14px; margin-bottom: 10px; }
        .hidden { display: none !important; }
    </style>

    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    @include('partials.store-header')

    <!-- Breadcrumb Begin -->
    <div class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__links">
                        <a href="./"><i class="fa fa-home"></i> Accueil</a>
                        <span>Compte</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb End -->

    <section class="account-wrap">
        <div class="container">
            <div id="guest-view" class="row">
                <div class="col-lg-12">
                    <div class="account-card text-center">
                        <h1 class="account-title">Espace client</h1>
                        <p>Connectez-vous pour accéder à votre tableau de bord personnalisé.</p>
                        <a href="./login.php" class="site-btn">Se connecter</a>
                        <a href="./register.php" class="site-btn" style="margin-left:10px;background:#071b36;">Créer un compte</a>
                    </div>
                </div>
            </div>

            <div id="customer-view" class="hidden">
                <div class="bzz-account-dashboard">
                    <aside class="bzz-account-sidebar">
                        <div class="bzz-account-sidebar__brand">
                            <span>ED</span>
                            <div>
                                <strong>Espace client</strong>
                                <small>E-Digit Shop</small>
                            </div>
                        </div>
                        <a href="#orders-list"><i class="fa fa-shopping-bag"></i> Mes commandes</a>
                        <a href="#orders-list"><i class="fa fa-truck"></i> Suivi de commande</a>
                        <a href="#profile-form"><i class="fa fa-user-o"></i> Mes informations</a>
                        <a href="#favorites-list"><i class="fa fa-heart-o"></i> Mes favoris</a>
                        <a href="#account-support-panel"><i class="fa fa-whatsapp"></i> Support WhatsApp</a>
                        <a href="#activities-list"><i class="fa fa-history"></i> Historique d'achat</a>
                        <button type="button" class="bzz-account-logout" data-account-logout><i class="fa fa-sign-out"></i> Déconnexion</button>
                    </aside>
                    <div class="bzz-account-main">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="account-card">
                            <h2 id="dashboard-greeting" class="account-title">Bonjour ðŸ‘‹</h2>
                            <div id="dashboard-summary"></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="account-card">
                            <h3 class="account-title">Mon profil</h3>
                            <form id="profile-form">
                                <div class="checkout__form__input"><label for="profile-firstName">Nom</label><input type="text" id="profile-firstName" required /></div>
                                <div class="checkout__form__input"><label for="profile-lastName">Post-nom</label><input type="text" id="profile-lastName" /></div>
                                <div class="checkout__form__input"><label for="profile-email">Email</label><input type="email" id="profile-email" disabled /></div>
                                <div class="checkout__form__input"><label for="profile-phone">Téléphone</label><input type="text" id="profile-phone" required /></div>
                                <div class="checkout__form__input"><label for="profile-address1">Adresse</label><input type="text" id="profile-address1" required /></div>
                                <div class="checkout__form__input"><label for="profile-address2">Adresse complémentaire</label><input type="text" id="profile-address2" /></div>
                                <div class="checkout__form__input"><label for="profile-city">Ville</label><input type="text" id="profile-city" /></div>
                                <div class="checkout__form__input"><label for="profile-country">Pays</label><input type="text" id="profile-country" /></div>
                                <button type="submit" class="site-btn">Enregistrer</button>
                                <button type="button" id="logout-btn" class="site-btn" style="background:#071b36;margin-left:10px;">Se déconnecter</button>
                            </form>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="account-card">
                            <h3 class="account-title">Mes commandes</h3>
                            <div id="orders-list"></div>
                        </div>
                        <div class="account-card">
                            <h3 class="account-title">Mes favoris</h3>
                            <div id="favorites-list"></div>
                        </div>
                        <div class="account-card">
                            <h3 class="account-title">Activités récentes</h3>
                            <div id="activities-list"></div>
                        </div>
                    </div>
                </div>
            </div>

                    </div>
                </div>
            <div id="account-msg" class="account-msg"></div>
        </div>
    </section>

    <!-- Instagram Begin -->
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
    <!-- Instagram End -->

    @include('partials.store-footer')

    <!-- Search Begin -->
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form">
                <input type="text" id="search-input" placeholder="Rechercher un produit, une formation ou un ebook...">
            </form>
        </div>
    </div>
    <!-- Search End -->

    <!-- Js Plugins -->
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
