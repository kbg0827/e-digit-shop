<?php require_once __DIR__ . '/includes/seo.php'; ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => 'Consultation & Formation | E-Digit shop',
        'description' => 'Formations, livres, ebooks et accompagnement E-Digit : catalogue de formation, supports numériques, orientation bien-être, produits Bzzworld et Cabinet Conseil E-Aide.',
        'path' => 'consultation',
        'structuredData' => [[
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => 'Formations et consultations E-Digit shop',
            'provider' => [
                '@id' => edigit_url('/') . '#organization',
            ],
            'areaServed' => 'Kinshasa',
            'serviceType' => [
                'Formation produits Bzzworld',
                'Formation vente en ligne',
                'Consultation bien-être',
                'Cabinet Conseil E-Aide',
            ],
            'url' => edigit_url('consultation'),
        ]],
    ]); ?>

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
    <link rel="stylesheet" href="css/style.css?v=20261106-promotions1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>

<body class="consultation-page">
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
            <li><a href="./shop-cart.php"><span class="icon_bag_alt"></span>
                <div class="tip">2</div>
            </a></li>
        </ul>
        <div class="offcanvas__logo">
            <a href="./index.php"><img src="img/logo.png" alt="E-Digit shop"></a>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth">
            <a href="./account.php">Compte</a>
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
                        <a href="./index.php"><img src="img/logo.png" alt="E-Digit shop"></a>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-7">
                    <nav class="header__menu">
                        <ul>
                            <li><a href="./index.php">Accueil</a></li>
                            <li><a href="./shop.php">Boutique</a></li>
                            <li class="active"><a href="./consultation.php">Consultation</a></li>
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
                            <li><a href="./shop-cart.php"><span class="icon_bag_alt"></span>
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
                        <span>Consultation</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb End -->
    <!-- Formation Section Begin -->
    <section id="formation" class="consultation-training spad">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 text-center">
                    <span class="consultation-kicker">Développer ses compétences</span>
                    <div class="section-title consultation-section-title">
                        <h2>Formation</h2>
                    </div>
                    <p class="consultation-lead consultation-lead--center">Choisissez une formation adaptée à votre objectif : mieux comprendre les produits, vendre en ligne, développer votre activité ou structurer votre communication digitale.</p>
                </div>
            </div>

            <div class="consultation-subsection">
                <div class="consultation-subsection__heading">
                    <span>01</span>
                    <div>
                        <h3>Catalogue de formation</h3>
                        <p>Recherchez, filtrez et sélectionnez une formation comme dans la boutique E-Digit.</p>
                    </div>
                </div>
                <div class="row training-shop">
                    <div class="col-lg-3 col-md-3">
                        <div id="training-sidebar" class="shop__sidebar"></div>
                    </div>
                    <div class="col-lg-9 col-md-9">
                        <div id="training-catalogue-content" class="row"></div>
                    </div>
                </div>
            </div>

            <div class="consultation-subsection consultation-subsection--ebooks">
                <div class="consultation-subsection__heading">
                    <span>02</span>
                    <div>
                        <h3>Livres &amp; ebooks</h3>
                        <p>Des supports pratiques à consulter à votre rythme et à utiliser au quotidien.</p>
                    </div>
                </div>
                <div class="ebook-grid">
                    <div class="product__item bzz-product-card bzz-ebook-card">
                        <a class="product__item__pic bzz-product-media" href="./shop-cart.php" data-ebook-request="Guide pratique de la vente en ligne" data-price-usd="10">
                            <div class="bzz-card-placeholder">
                                <img src="img/ebooks/guide-vente-en-ligne.webp" alt="Guide pratique de la vente en ligne" loading="lazy">
                            </div>
                            <div class="label new">Ebook PDF</div>
                            <span class="bzz-product-quick">Commander</span>
                        </a>
                        <div class="product__item__text">
                            <div class="bzz-product-meta"><span>Vente en ligne</span><span>Ebook PDF</span></div>
                            <h6><a href="./shop-cart.php" data-ebook-request="Guide pratique de la vente en ligne" data-price-usd="10">Guide pratique de la vente en ligne</a></h6>
                            <p class="bzz-product-short">Un guide simple pour apprendre à présenter ses produits, organiser ses statuts WhatsApp et convertir ses prospects.</p>
                            <p class="bzz-product-stock">Disponible</p>
                            <div class="bzz-product-bottom">
                                <div class="product__price">$10</div>
                                <button type="button" class="bzz-card-cart" data-ebook-request="Guide pratique de la vente en ligne" data-price-usd="10" aria-label="Commander le Guide pratique de la vente en ligne"><span class="icon_bag_alt"></span></button>
                            </div>
                        </div>
                    </div>
                    <div class="product__item bzz-product-card bzz-ebook-card">
                        <a class="product__item__pic bzz-product-media" href="./shop-cart.php" data-ebook-request="Manuel d'accompagnement Bzzworld" data-price-usd="8">
                            <div class="bzz-card-placeholder">
                                <img src="img/ebooks/manuel-accompagnement-bzzworld.webp" alt="Manuel d'accompagnement Bzzworld" loading="lazy">
                            </div>
                            <div class="label new">Ebook PDF</div>
                            <span class="bzz-product-quick">Commander</span>
                        </a>
                        <div class="product__item__text">
                            <div class="bzz-product-meta"><span>Orientation client</span><span>Ebook PDF</span></div>
                            <h6><a href="./shop-cart.php" data-ebook-request="Manuel d'accompagnement Bzzworld" data-price-usd="8">Manuel d'accompagnement Bzzworld</a></h6>
                            <p class="bzz-product-short">Un support pour mieux comprendre les produits, les questions fréquentes et l'orientation client.</p>
                            <p class="bzz-product-stock">Disponible</p>
                            <div class="bzz-product-bottom">
                                <div class="product__price">$8</div>
                                <button type="button" class="bzz-card-cart" data-ebook-request="Manuel d'accompagnement Bzzworld" data-price-usd="8" aria-label="Commander le Manuel d'accompagnement Bzzworld"><span class="icon_bag_alt"></span></button>
                            </div>
                        </div>
                    </div>
                    <div class="product__item bzz-product-card bzz-ebook-card">
                        <a class="product__item__pic bzz-product-media" href="./shop-cart.php" data-ebook-request="Carnet de suivi business" data-price-usd="5">
                            <div class="bzz-card-placeholder">
                                <img src="img/ebooks/carnet-suivi-business.webp" alt="Carnet de suivi business" loading="lazy">
                            </div>
                            <div class="label new">PDF imprimable</div>
                            <span class="bzz-product-quick">Acheter</span>
                        </a>
                        <div class="product__item__text">
                            <div class="bzz-product-meta"><span>Suivi business</span><span>PDF imprimable</span></div>
                            <h6><a href="./shop-cart.php" data-ebook-request="Carnet de suivi business" data-price-usd="5">Carnet de suivi business</a></h6>
                            <p class="bzz-product-short">Un outil pratique pour suivre ses prospects, ses rendez-vous, ses ventes et ses objectifs.</p>
                            <p class="bzz-product-stock">Disponible</p>
                            <div class="bzz-product-bottom">
                                <div class="product__price">$5</div>
                                <button type="button" class="bzz-card-cart" data-ebook-request="Carnet de suivi business" data-price-usd="5" aria-label="Acheter le Carnet de suivi business"><span class="icon_bag_alt"></span></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row consultation-form-row">
                <div class="col-lg-12 text-center">
                    <a href="./shop-cart.php" class="site-btn">Voir mon panier formation</a>
                </div>
            </div>
        </div>
    </section>
    <!-- Formation Section End -->

    <!-- E-Aide Section Begin -->
    <section id="prendre-rendez-vous" class="consultation-appointment spad">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 text-center">
                    <span class="consultation-kicker">Écoute et orientation</span>
                    <div class="section-title consultation-section-title">
                        <h2>Consultation</h2>
                    </div>
                    <p class="consultation-lead consultation-lead--center">Prenez rendez-vous pour une orientation selon votre besoin : bien-être, usage des produits Bzzworld, vie familiale, organisation d’activité ou accompagnement personnel.</p>
                </div>
            </div>

            <div class="row consultation-consulting-row">
                <div class="col-lg-6">
                    <div class="consultation-appointment__intro">
                        <span class="consultation-kicker">Bien-être &amp; produits</span>
                        <h2>Orientation bien-être et usage responsable</h2>
                        <p>Un temps d'échange pour clarifier votre besoin, mieux comprendre les produits et recevoir une orientation prudente et personnalisée.</p>
                        <ul class="appointment-options">
                            <li><i class="fa fa-check"></i> Échange d’information sur le bien-être</li>
                            <li><i class="fa fa-check"></i> Orientation sur la consommation responsable des produits Bzzworld</li>
                            <li><i class="fa fa-check"></i> Suivi après achat</li>
                            <li><i class="fa fa-check"></i> Conseils sur le choix des produits selon les besoins</li>
                            <li><i class="fa fa-check"></i> Accompagnement individuel</li>
                        </ul>
                        <p class="consultation-disclaimer"><i class="fa fa-info-circle"></i> Cet échange ne constitue ni un diagnostic, ni une prescription, ni un traitement. Les produits présentés ne sont pas proposés pour prévenir ou traiter une maladie. Respectez leur notice et demandez conseil à un professionnel de santé en cas de traitement, de grossesse, d’allaitement, de maladie ou pour un enfant.</p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="eaide-panel">
                        <span class="consultation-kicker">Cabinet Conseil E-Aide</span>
                        <h2>Écoute - Orientation - Conseils</h2>
                        <p>Le Cabinet Conseil E-Aide accompagne les personnes, les familles, les entrepreneurs et les groupes à travers des échanges constructifs, des conseils pratiques et une orientation adaptée.</p>
                        <div class="eaide-services">
                            <div class="eaide-service"><i class="fa fa-home"></i><span>Vie familiale et conjugale</span></div>
                            <div class="eaide-service"><i class="fa fa-heart-o"></i><span>Conseils Bien-être</span></div>
                            <div class="eaide-service"><i class="fa fa-briefcase"></i><span>Conseils Business</span></div>
                            <div class="eaide-service"><i class="fa fa-comments-o"></i><span>Causeries éducatives</span></div>
                        </div>
                        <a href="#consultation-modal" class="primary-btn" data-consultation-request="Cabinet Conseil E-Aide" data-toggle="modal" data-target="#consultation-modal">Prendre rendez-vous avec E-Aide</a>
                    </div>
                </div>
            </div>

            <div class="row consultation-form-row">
                <div class="col-lg-12 text-center">
                    <button type="button" class="site-btn" data-toggle="modal" data-target="#consultation-modal">Prendre rendez-vous</button>
                </div>
            </div>
        </div>
    </section>
    <!-- Appointment Section End -->

    <!-- Formation Modal Begin -->
    <div class="modal fade" id="formation-modal" tabindex="-1" role="dialog" aria-labelledby="formationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content consultation-form-card">
                <div class="modal-header">
                    <h5 class="modal-title" id="formationModalLabel">Demander une formation ou un ebook</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="formation-form" action="#" method="post">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="formation-fullname">Nom complet</label>
                                <input id="formation-fullname" name="fullName" type="text" placeholder="Votre nom complet" required>
                            </div>
                            <div class="col-md-6">
                                <label for="formation-phone">Téléphone / WhatsApp</label>
                                <input id="formation-phone" name="phone" type="tel" placeholder="+243 ..." required>
                            </div>
                            <div class="col-md-6">
                                <label for="formation-email">Email</label>
                                <input id="formation-email" name="email" type="email" placeholder="vous@email.com">
                            </div>
                            <div class="col-md-6">
                                <label for="formation-type">Type de demande</label>
                                <select id="formation-type" name="trainingType" required>
                                    <option value="">Choisir une demande</option>
                                    <option value="Catalogue de formation">Catalogue de formation</option>
                                    <option value="Formation Produits Bzzworld">Formation Produits Bzzworld</option>
                                    <option value="Formation Vente en ligne">Formation Vente en ligne</option>
                                    <option value="Formation Business & Réseau">Formation Business &amp; Réseau</option>
                                    <option value="Formation Communication Digitale">Formation Communication Digitale</option>
                                    <option value="Achat livre / ebook">Achat livre / ebook</option>
                                    <option value="Autre demande">Autre demande</option>
                                </select>
                            </div>
                            <div class="col-lg-12">
                                <label for="formation-item">Formation, livre ou ebook souhaité</label>
                                <input id="formation-item" name="requestedItem" type="text" placeholder="Ex. Guide pratique de la vente en ligne">
                                <input type="hidden" id="formation-price" name="priceUsd">
                            </div>
                            <div class="col-lg-12">
                                <label for="formation-message">Message</label>
                                <textarea id="formation-message" name="message" placeholder="Expliquez brièvement ce que vous souhaitez apprendre ou commander."></textarea>
                            </div>
                            <div class="col-lg-12">
                                <label class="bzz-legal-consent" for="formation-legal">
                                    <input id="formation-legal" name="legalAccepted" type="checkbox" value="1" required>
                                    <span>J’accepte les <a href="./conditions-vente.php" target="_blank">conditions de vente</a> et la <a href="./confidentialite.php" target="_blank">politique de confidentialité</a>.</span>
                                </label>
                            </div>
                            <div class="col-lg-12" hidden>
                                <label for="formation-honeypot">Merci de laisser ce champ vide</label>
                                <input id="formation-honeypot" name="honeypot" type="text" autocomplete="off">
                            </div>
                            <div class="col-lg-12">
                                <button type="submit" class="site-btn">Envoyer la demande</button>
                                <p id="formation-feedback" class="consultation-feedback" aria-live="polite"></p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Formation Modal End -->

    <!-- Consultation Modal Begin -->
    <div class="modal fade" id="consultation-modal" tabindex="-1" role="dialog" aria-labelledby="consultationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content consultation-form-card consultation-form-card--appointment">
                <div class="modal-header">
                    <h5 class="modal-title" id="consultationModalLabel">Prendre rendez-vous</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p><strong>Tarif consultation : $20</strong></p>
                    <form id="consultation-form" action="#" method="post">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="consultation-fullname">Nom complet</label>
                                <input id="consultation-fullname" name="fullName" type="text" placeholder="Votre nom complet" required>
                            </div>
                            <div class="col-md-6">
                                <label for="consultation-phone">Téléphone / WhatsApp</label>
                                <input id="consultation-phone" name="phone" type="tel" placeholder="+243 ..." required>
                            </div>
                            <div class="col-md-6">
                                <label for="consultation-email">Email</label>
                                <input id="consultation-email" name="email" type="email" placeholder="vous@email.com">
                            </div>
                            <div class="col-md-6">
                                <label for="consultation-subject">Type de consultation</label>
                                <select id="consultation-subject" name="subject" required>
                                    <option value="">Choisir une consultation</option>
                                    <option value="Orientation bien-être">Orientation bien-être</option>
                                    <option value="Orientation produits Bzzworld">Orientation produits Bzzworld</option>
                                    <option value="Suivi consommation produits">Suivi consommation produits</option>
                                    <option value="Cabinet Conseil E-Aide">Cabinet Conseil E-Aide</option>
                                    <option value="Vie familiale et conjugale">Vie familiale et conjugale</option>
                                    <option value="Conseils Bien-être">Conseils Bien-être</option>
                                    <option value="Conseils Business">Conseils Business</option>
                                    <option value="Causeries éducatives">Causeries éducatives</option>
                                    <option value="Autre">Autre</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="consultation-date">Date souhaitée</label>
                                <input id="consultation-date" name="preferredDate" type="date">
                            </div>
                            <div class="col-md-6">
                                <label for="consultation-time">Heure souhaitée</label>
                                <input id="consultation-time" name="preferredTime" type="time">
                            </div>
                            <div class="col-lg-12">
                                <label for="consultation-format">Format du rendez-vous</label>
                                <select id="consultation-format" name="preferredFormat">
                                    <option value="En ligne">En ligne</option>
                                    <option value="Téléphone / WhatsApp">Téléphone / WhatsApp</option>
                                    <option value="Présentiel à Kinshasa">Présentiel à Kinshasa</option>
                                </select>
                            </div>
                            <div class="col-lg-12">
                                <label for="consultation-message">Message</label>
                                <textarea id="consultation-message" name="message" placeholder="Décrivez votre besoin général, sans transmettre de diagnostic ni de document médical confidentiel."></textarea>
                                <input type="hidden" id="consultation-price" name="priceUsd" value="20">
                            </div>
                            <div class="col-lg-12">
                                <p class="consultation-disclaimer"><i class="fa fa-shield"></i> Ne transmettez pas de données médicales sensibles dans ce formulaire. Cet échange ne remplace pas un professionnel de santé.</p>
                                <label class="bzz-legal-consent" for="consultation-legal">
                                    <input id="consultation-legal" name="legalAccepted" type="checkbox" value="1" required>
                                    <span>J’accepte les <a href="./conditions-vente.php" target="_blank">conditions de vente</a> et la <a href="./confidentialite.php" target="_blank">politique de confidentialité</a>.</span>
                                </label>
                            </div>
                            <div class="col-lg-12" hidden>
                                <label for="consultation-honeypot">Merci de laisser ce champ vide</label>
                                <input id="consultation-honeypot" name="honeypot" type="text" autocomplete="off">
                            </div>
                            <div class="col-lg-12">
                                <button type="submit" class="site-btn">Envoyer la demande de rendez-vous</button>
                                <p id="consultation-feedback" class="consultation-feedback" aria-live="polite"></p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Consultation Modal End -->

    <!-- Footer Section Begin -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 col-sm-7">
                    <div class="footer__about">
                        <div class="footer__logo">
                            <a href="./index.php"><img src="img/logo.png" alt="E-Digit shop"></a>
                        </div>
                        <p>Votre espace pour commander, vous former et recevoir un accompagnement E-Digit adapte a vos objectifs.</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-5">
                    <div class="footer__widget">
                        <h6>Liens rapides</h6>
                        <ul>
                            <li><a href="./index.php">Accueil</a></li>
                            <li><a href="./shop.php">Boutique</a></li>
                            <li><a href="./consultation.php">Consultation</a></li>
                            <li><a href="./contact.php">Contact</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-4">
                    <div class="footer__widget">
                        <h6>Compte</h6>
                        <ul>
                            <li><a href="./account.php">Mon compte</a></li>
                            <li><a href="./shop-cart.php">Panier</a></li>
                            <li><a href="./checkout.php">Commande</a></li>
                            <li><a href="./shop.php">Favoris</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4 col-md-8 col-sm-8">
                    <div class="footer__newslatter">
                        <h6>NEWSLETTER</h6>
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
                        <p>Copyright &copy; <?php echo date('Y'); ?> E-Digit shop. Tous droits réservés.</p>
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
    <script src="js/bzzworld-products.js?v=20261106-promotions1"></script>
    <script src="js/edigit-api.js?v=20260928-security1"></script>
    <script src="js/bzzworld-store.js?v=20261106-promotions1"></script>
    <script src="js/consultation.js?v=20260928-security1"></script>
    <script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>

</html>
