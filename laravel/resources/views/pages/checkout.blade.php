<?php ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Finalisez votre commande E-Digit shop et confirmez les details avec un conseiller.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="canonical" href="./checkout.php">

    @include('partials.favicon')

    <title>Commande | E-Digit shop</title>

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
            <form action="./contact" class="checkout__form">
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
        <script src="js/main.js?v=1.7.7"></script>
        <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

    </html>
