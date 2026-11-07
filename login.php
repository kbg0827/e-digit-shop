<?php require_once __DIR__ . '/includes/security.php'; ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Connectez-vous a votre compte client E-Digit shop.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./login.php">

    
    <link rel="icon" type="image/png" href="./img/logo.png">
    <link rel="apple-touch-icon" href="./img/logo.png">

    <title>Connexion | E-Digit shop</title>

    <!-- Google Font -->
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/jquery-ui-1.14.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup-1.2.0.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261107-promotions2" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>

<body class="auth-page auth-page--login">
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget">
            <li><span class="icon_search search-switch"></span></li>
            <li><a href="./shop.php"><span class="icon_heart_alt"></span><div class="tip">0</div></a></li>
            <li><a href="./shop-cart.php"><span class="icon_bag_alt"></span><div class="tip">0</div></a></li>
        </ul>
        <div class="offcanvas__logo">
            <a href="./index.php"><img src="img/logo.png" alt=""></a>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth">
            <a href="./login.php">Connexion</a>
            <a href="./register.php">Inscription</a>
        </div>
    </div>

    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2">
                    <div class="header__logo">
                        <a href="./index.php"><img src="img/logo.png" alt=""></a>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-7">
                    <nav class="header__menu">
                        <ul>
                            <li><a href="./index.php">Accueil</a></li>
                            <li><a href="./shop.php">Boutique</a></li>
                            <li><a href="./consultation.php">Consultation</a></li>
                            <li class="active"><a href="./account.php">Compte</a></li>
                            <li><a href="./contact.php">Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3">
                    <div class="header__right">
                        <div class="header__right__auth">
                            <a href="./login.php">Connexion</a>
                            <a href="./register.php">Inscription</a>
                        </div>
                        <ul class="header__right__widget">
                            <li><span class="icon_search search-switch"></span></li>
                            <li><a href="./shop.php"><span class="icon_heart_alt"></span><div class="tip">0</div></a></li>
                            <li><a href="./shop-cart.php"><span class="icon_bag_alt"></span><div class="tip">0</div></a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="canvas__open">
                <i class="fa fa-bars"></i>
            </div>
        </div>
    </header>

    <div class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__links">
                        <a href="./index.php"><i class="fa fa-home"></i> Accueil</a>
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
                            <a href="./shop.php">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-2.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./shop.php">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-3.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./shop.php">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-4.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./shop.php">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-5.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./shop.php">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-4 p-0">
                    <div class="instagram__item set-bg" data-setbg="img/instagram/insta-6.jpg">
                        <div class="instagram__text">
                            <i class="fa fa-instagram"></i>
                            <a href="./shop.php">@ edigit_shop</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 col-sm-7">
                    <div class="footer__about">
                        <div class="footer__logo">
                            <a href="./index.php"><img src="img/logo.png" alt=""></a>
                        </div>
                        <p>E-Digit Shop accompagne vos commandes, formations, livres, eBooks et consultations en RDC.</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-5">
                    <div class="footer__widget">
                        <h6>Liens utiles</h6>
                        <ul>
                            <li><a href="./shop.php">À propos</a></li>
                            <li><a href="./shop.php">Formations</a></li>
                            <li><a href="./shop.php">Contact</a></li>
                            <li><a href="./shop.php">Livraison & retours</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-4">
                    <div class="footer__widget">
                        <h6>Compte</h6>
                        <ul>
                            <li><a href="./account.php">Mon compte</a></li>
                            <li><a href="./shop.php">Suivi des commandes</a></li>
                            <li><a href="./shop.php">Commande</a></li>
                            <li><a href="./shop.php">Favoris</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-8 col-sm-8">
                    <div class="footer__newslatter">
                        <h6>Contact rapide</h6>
                        <form action="./contact.php">
                            <input type="text" placeholder="Email">
                            <button type="submit" class="site-btn">Envoyer</button>
                        </form>
                        <div class="footer__social">
                            <a href="./shop.php"><i class="fa fa-facebook"></i></a>
                            <a href="./shop.php"><i class="fa fa-twitter"></i></a>
                            <a href="./shop.php"><i class="fa fa-youtube-play"></i></a>
                            <a href="./shop.php"><i class="fa fa-instagram"></i></a>
                            <a href="./shop.php"><i class="fa fa-pinterest"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="footer__copyright__text">
                        <p>Copyright &copy; <?php echo date('Y'); ?> E-Digit Shop. Tous droits réservés.</p>
                    </div>
                </div>
            </div>
        </div>
    </footer>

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
    <script src="js/bzzworld-products.js?v=20261107-promotions2"></script>
    <script src="js/edigit-api.js?v=20260928-security1"></script>
    <script src="js/bzzworld-store.js?v=20261107-promotions2"></script>
    <script src="js/edigit-account.js?v=20261107-promotions2"></script>
    <script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
