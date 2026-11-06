<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/seo.php';

$applicationSubject = 'Candidature Stage E-Digit - Poste choisi';
$applicationTemplate = "Bonjour E-Digit,\n\nJe souhaite déposer ma candidature au programme de stage-formation.\n\nNom :\nÂge :\nCommune :\nPoste choisi :\nNuméro WhatsApp :\nCourte motivation :\nCV disponible : Oui / Non";
$emailHref = 'mailto:centreeaide@gmail.com?subject=' . rawurlencode($applicationSubject)
    . '&body=' . rawurlencode($applicationTemplate);
$whatsappHref = 'https://wa.me/243849268413?text=' . rawurlencode($applicationTemplate);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => 'Stage-formation métiers du numérique | Annonces E-Digit',
        'description' => 'E-Digit recrute des jeunes de 18 à 25 ans pour un programme pratique de formation et de stage en création de contenu, montage vidéo, community management et voix off.',
        'keywords' => 'stage numérique Kinshasa, formation créateur de contenu, stage community manager RDC, monteur vidéo, voix off, recrutement E-Digit',
        'path' => 'annonces',
        'image' => edigit_asset('img/annonces/offre-stage-formation-edigit.webp'),
        'ogTitle' => 'E-Digit recrute : stage-formation dans les métiers du numérique',
        'ogDescription' => '3 mois de formation pratique et 3 mois de stage probatoire. Débutants acceptés, candidatures féminines vivement encouragées.',
        'structuredData' => [
            edigit_breadcrumb_schema(['Accueil' => '/', 'Annonces' => 'annonces']),
            [
                '@context' => 'https://schema.org',
                '@type' => 'JobPosting',
                'title' => 'Programme de stage-formation dans les métiers du numérique',
                'description' => 'E-Digit recherche des créateurs de contenu, monteurs vidéo, community managers et voix off âgés de 18 à 25 ans pour 3 mois de formation pratique suivis de 3 mois de stage probatoire.',
                'datePosted' => '2026-08-07',
                'employmentType' => 'INTERN',
                'directApply' => true,
                'hiringOrganization' => [
                    '@type' => 'Organization',
                    '@id' => edigit_url('/') . '#organization',
                    'name' => 'E-Digit Shop',
                    'legalName' => 'E-digit Distributions Inc.',
                    'sameAs' => edigit_url('/'),
                    'logo' => edigit_asset('img/logo.png'),
                ],
                'jobLocation' => [
                    '@type' => 'Place',
                    'address' => [
                        '@type' => 'PostalAddress',
                        'addressLocality' => 'Kinshasa',
                        'addressCountry' => 'CD',
                    ],
                ],
                'qualifications' => 'Avoir entre 18 et 25 ans, être motivé, disponible et prêt à apprendre. Aucune expérience exigée.',
            ],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261106-promotions1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page announcement-page">
    <div id="preloder"><div class="loader"></div></div>
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="./index.php">E-Digit Shop</a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>
    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li><a href="./consultation.php">Formation &amp; Consultation</a></li><li class="active"><a href="./annonces.php">Annonces</a></li><li><a href="./a-propos.php">À propos</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div>
                <div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>
    <div class="breadcrumb-option">
        <div class="container"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span>Annonces</span></div></div>
    </div>

    <main>
        <section class="announcement-hero" aria-labelledby="announcement-title">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6">
                        <div class="announcement-hero__content">
                            <span class="announcement-kicker"><i class="fa fa-bullhorn" aria-hidden="true"></i> Offre de stage-formation</span>
                            <h1 id="announcement-title">Construisez votre première expérience dans les métiers du numérique.</h1>
                            <p>E-Digit recherche des jeunes motivés pour apprendre sur des projets réels et intégrer un stage probatoire encadré.</p>
                            <div class="announcement-hero__meta" aria-label="Informations principales">
                                <span><i class="fa fa-user" aria-hidden="true"></i> 18 à 25 ans</span>
                                <span><i class="fa fa-calendar" aria-hidden="true"></i> Programme de 6 mois</span>
                                <span><i class="fa fa-graduation-cap" aria-hidden="true"></i> Débutants acceptés</span>
                            </div>
                            <div class="announcement-actions">
                                <a class="announcement-btn announcement-btn--primary" href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp" aria-hidden="true"></i> Candidater sur WhatsApp</a>
                                <a class="announcement-btn announcement-btn--ghost" href="#details-offre">Voir les conditions</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <figure class="announcement-poster">
                            <img src="img/annonces/offre-stage-formation-edigit.webp" alt="Affiche E-Digit Nous recrutons, stage de formation dans les métiers du numérique" width="1254" height="1254">
                            <figcaption>Programme E-Digit · Création de contenu, montage vidéo, community management et voix off</figcaption>
                        </figure>
                    </div>
                </div>
            </div>
        </section>

        <section class="announcement-details spad" id="details-offre" aria-labelledby="offer-heading">
            <div class="container">
                <div class="bzz-section-heading bzz-section-heading--center">
                    <span>Rejoignez notre équipe</span>
                    <h2 id="offer-heading">Offre de stage-formation chez E-Digit</h2>
                    <p>Choisissez le profil qui vous correspond et envoyez une candidature complète.</p>
                </div>

                <div class="announcement-profiles" aria-label="Profils recherchés">
                    <article class="announcement-profile"><i class="fa fa-video-camera" aria-hidden="true"></i><div><h3>Créateur de contenu</h3><p>Imaginer, préparer et publier des contenus utiles.</p></div></article>
                    <article class="announcement-profile"><i class="fa fa-film" aria-hidden="true"></i><div><h3>Monteur vidéo</h3><p>Organiser les images, le son et le rythme des vidéos.</p></div></article>
                    <article class="announcement-profile"><i class="fa fa-users" aria-hidden="true"></i><div><h3>Community Manager</h3><p>Animer les pages et dialoguer avec la communauté.</p></div></article>
                    <article class="announcement-profile"><i class="fa fa-microphone" aria-hidden="true"></i><div><h3>Voix off</h3><p>Enregistrer des narrations claires pour différents formats.</p></div></article>
                </div>

                <div class="row announcement-info-grid">
                    <div class="col-lg-6">
                        <article class="announcement-card">
                            <span class="announcement-card__icon"><i class="fa fa-check-circle" aria-hidden="true"></i></span>
                            <h3>Conditions</h3>
                            <ul class="announcement-checklist">
                                <li>Avoir entre 18 et 25 ans.</li>
                                <li>Aucune expérience exigée.</li>
                                <li>Être motivé, disponible et prêt à apprendre.</li>
                                <li>Rechercher un stage ou une première expérience encadrée.</li>
                            </ul>
                            <p class="announcement-highlight"><i class="fa fa-female" aria-hidden="true"></i> Les candidatures féminines sont vivement encouragées.</p>
                        </article>
                    </div>
                    <div class="col-lg-6">
                        <article class="announcement-card">
                            <span class="announcement-card__icon"><i class="fa fa-line-chart" aria-hidden="true"></i></span>
                            <h3>Déroulement</h3>
                            <ol class="announcement-timeline">
                                <li><span>01</span><div><strong>3 mois de formation pratique</strong><p>Apprentissage guidé des méthodes et des outils.</p></div></li>
                                <li><span>02</span><div><strong>3 mois de stage probatoire</strong><p>Mise en pratique dans un cadre encadré.</p></div></li>
                                <li><span>03</span><div><strong>Projets réels</strong><p>Accompagnement sur des besoins concrets d’E-Digit.</p></div></li>
                                <li><span>04</span><div><strong>Évaluation</strong><p>Selon les progrès, la discipline et les résultats.</p></div></li>
                            </ol>
                        </article>
                    </div>
                </div>

                <article class="legal-card" id="conditions-participation">
                    <h2>Conditions à convenir avant de participer</h2>
                    <p>Le programme annoncé prévoit 3 mois de formation pratique puis 3 mois de stage encadré. Les dates d’entrée, le lieu exact, les horaires, les missions et le nom de l’encadrant doivent être confirmés par écrit avant le début.</p>
                    <p>La rémunération ou l’indemnisation, les éventuels frais de formation, le matériel fourni, les modalités de transport et la couverture en cas d’accident ne sont pas précisés dans cette annonce. Demandez ces éléments avant d’accepter. Une candidature ne constitue ni une admission, ni une convention de stage, ni un contrat de travail.</p>
                    <p>Une convention adaptée doit fixer les objectifs pédagogiques, les responsabilités, les conditions d’arrêt, l’évaluation, la confidentialité et les droits sur les travaux réalisés. L’utilisation publique de votre image, de votre voix ou de votre témoignage nécessite un accord distinct. Aucun emploi, certificat reconnu ou revenu n’est garanti à l’issue du programme.</p>
                    <p>Envoyez uniquement les renseignements utiles à votre candidature. N’envoyez pas de pièce d’identité, de dossier médical ou de coordonnées de tiers lors du premier contact. Les données servent à traiter votre candidature selon la <a href="./confidentialite.php">politique de confidentialité</a>. Les durées de conservation et l’inscription éventuelle à un vivier doivent être précisées séparément.</p>
                    <p>Conditions actualisées le 28 septembre 2026.</p>
                </article>

                <article class="announcement-apply" aria-labelledby="apply-heading">
                    <div class="row align-items-center">
                        <div class="col-lg-7">
                            <span class="announcement-kicker announcement-kicker--light">Votre candidature</span>
                            <h2 id="apply-heading">Présentez-vous en quelques lignes.</h2>
                            <p>Indiquez votre nom, votre âge, votre commune, le poste choisi, votre numéro WhatsApp et une courte motivation. Joignez votre CV si vous en avez un.</p>
                            <div class="announcement-subject"><span>Objet de l’e-mail</span><strong>Candidature Stage E-Digit - suivi du poste choisi</strong></div>
                        </div>
                        <div class="col-lg-5">
                            <div class="announcement-contact-box">
                                <a href="<?= htmlspecialchars($emailHref, ENT_QUOTES, 'UTF-8') ?>"><i class="fa fa-envelope-o" aria-hidden="true"></i><span><small>E-mail</small>centreeaide@gmail.com</span></a>
                                <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp" aria-hidden="true"></i><span><small>WhatsApp</small>+243 849 268 413</span></a>
                                <a href="https://e-digitshop.onlinewebshop.net/"><i class="fa fa-globe" aria-hidden="true"></i><span><small>Site</small>e-digitshop.onlinewebshop.net</span></a>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </main>

    <footer class="footer"></footer>
    <script src="js/jquery-3.7.1.min.js"></script>
    <script src="js/bootstrap-4.6.2.bundle.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/bzzworld-products.js?v=20261106-promotions1"></script>
    <script src="js/edigit-api.js?v=20260928-security1"></script>
    <script src="js/bzzworld-store.js?v=20261106-promotions1"></script>
    <script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
