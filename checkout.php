<?php require_once __DIR__ . '/includes/security.php'; ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Finalisez votre commande E-Digit shop et confirmez les details avec un conseiller.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./checkout.php">

    
    <link rel="icon" type="image/png" href="./img/logo.png">
    <link rel="apple-touch-icon" href="./img/logo.png">

    <title>Commande | E-Digit shop</title>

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

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Offcanvas Menu Begin -->
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget">
            <li><span class="icon_search search-switch"></span></li>
            <li><a href="./shop.php"><span class="icon_heart_alt"></span>
                <div class="tip">2</div>
            </a></li>
            <li><a href="./shop.php"><span class="icon_bag_alt"></span>
                <div class="tip">2</div>
            </a></li>
        </ul>
        <div class="offcanvas__logo">
            <a href="./index.php"><img src="img/logo.png" alt=""></a>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth">
            <a href="./shop.php">Compte</a>
            <a href="./consultation.php">Consultation</a>
        </div>
    </div>
    <!-- Offcanvas Menu End -->

    <!-- Header Section Begin -->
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
                            <li class="active"><a href="./shop.php">Boutique</a></li>
                            <li><a href="./consultation.php">Consultation</a></li>
                            <li><a href="./account.php">Compte</a></li>
                            <li><a href="./contact.php">Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3">
                    <div class="header__right">
                        <div class="header__right__auth">
                            <a href="./account.php">Compte</a>
                            <a href="./consultation.php">Consultation</a>
                        </div>
                        <ul class="header__right__widget">
                            <li><span class="icon_search search-switch"></span></li>
                            <li><a href="./shop.php"><span class="icon_heart_alt"></span>
                                <div class="tip">2</div>
                            </a></li>
                            <li><a href="./shop.php"><span class="icon_bag_alt"></span>
                                <div class="tip">2</div>
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="canvas__open">
                <i class="fa fa-bars"></i>
            </div>
        </div>
    </header>
    <!-- Header Section End -->

    <!-- Breadcrumb Begin -->
    <div class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__links">
                        <a href="./index.php"><i class="fa fa-home"></i> Accueil</a>
                        <span>Panier</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb End -->

    <!-- Checkout Section Begin -->
    <section class="checkout spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="cart-page-title">Finaliser la commande</h1>
                    <h6 class="coupon__link"><span class="icon_tag_alt"></span> Vous avez un code promo ? Entrez-le dans le resume panier.</h6>
                </div>
            </div>
            <form action="./contact.php" class="checkout__form">
                <div class="row">
                    <div class="col-lg-8">
                        <h5>Informations client</h5>
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="checkout__form__input">
                                    <p>Nom <span>*</span></p>
                                    <input type="text" placeholder="Votre nom">
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="checkout__form__input">
                                    <p>Post-nom / Prénom</p>
                                    <input type="text" placeholder="Votre prénom ou post-nom">
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="checkout__form__input">
                                    <p>Pays / tarif <span>*</span></p>
                                    <input type="text" value="RDC" placeholder="Pays">
                                </div>
                                <div class="checkout__form__input">
                                    <p>Adresse <span>*</span></p>
                                    <input type="text" placeholder="Commune, ville, avenue">
                                    <input type="text" placeholder="Référence de livraison ou précision utile">
                                </div>
                                <div class="checkout__form__input">
                                    <p>Ville <span>*</span></p>
                                    <input type="text" value="Kinshasa" placeholder="Votre ville">
                                </div>
                                <div class="checkout__form__input">
                                    <p>Commune / quartier</p>
                                    <input type="text" placeholder="Commune ou quartier">
                                </div>
                                <div class="checkout__form__input">
                                    <p>Référence</p>
                                    <input type="text" placeholder="Point de repère">
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="checkout__form__input">
                                    <p>Téléphone / WhatsApp <span>*</span></p>
                                    <input type="text" placeholder="+243...">
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="checkout__form__input">
                                    <p>Email <span>*</span></p>
                                    <input type="email" placeholder="email@exemple.com">
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="checkout__form__checkbox">
                                    <label for="acc">
                                        Creer un compte ?
                                        <input type="checkbox" id="acc">
                                        <span class="checkmark"></span>
                                    </label>
                                    <p>Vous pouvez créer un compte pour suivre plus facilement vos commandes.</p>
                                    </div>
                                    <div class="checkout__form__input">
                                        <p>Mot de passe <span>*</span></p>
                                        <input type="password">
                                    </div>
                                    <div class="checkout__form__checkbox">
                                        <label for="note">
                                            Ajouter une note à la commande
                                            <input type="checkbox" id="note">
                                            <span class="checkmark"></span>
                                        </label>
                                    </div>
                                    <div class="checkout__form__input">
                                        <p>Notes de commande</p>
                                        <input type="text"
                                        placeholder="Précision livraison, produit souhaité ou heure de contact">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="checkout__order">
                                <h5>Votre commande</h5>
                                <div class="checkout__order__product">
                                    <ul>
                                        <li>
                                            <span class="top__text">Produit</span>
                                            <span class="top__text__right">Total</span>
                                        </li>
                                        <li>Panier en cours de chargement <span>À confirmer</span></li>
                                    </ul>
                                </div>
                                <div class="checkout__order__total">
                                    <ul>
                                        <li>Sous-total <span>0</span></li>
                                        <li>Total <span>À confirmer</span></li>
                                    </ul>
                                </div>
                                <div class="checkout__order__widget">
                                    <label for="o-acc">
                                        Creer un compte ?
                                        <input type="checkbox" id="o-acc">
                                        <span class="checkmark"></span>
                                    </label>
                                    <p>Si vous avez déjà un compte, connectez-vous avant de valider la commande.</p>
                                    <label for="check-payment">
                                        Paiement après confirmation
                                        <input type="checkbox" id="check-payment">
                                        <span class="checkmark"></span>
                                    </label>
                                    <label for="paypal">
                                        Confirmation WhatsApp
                                        <input type="checkbox" id="paypal">
                                        <span class="checkmark"></span>
                                    </label>
                                </div>
                                <button type="submit" class="site-btn">Envoyer la commande</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
        <!-- Checkout Section End -->

        <!-- Instagram Begin -->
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
        <!-- Instagram End -->

        <!-- Footer Section Begin -->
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
        <!-- Footer Section End -->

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
        <script src="js/bzzworld-products.js?v=20261107-promotions2"></script>
        <script src="js/edigit-api.js?v=20260928-security1"></script>
        <script src="js/bzzworld-store.js?v=20261107-promotions2"></script>
        <script src="js/main.js?v=20260928-security1"></script>
        <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

    </html>
