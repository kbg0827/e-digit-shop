<?php
require_once __DIR__ . '/includes/seo.php';

$courses = [
    ['produits-bzzworld', 'Formation Produits Bzzworld', 'En ligne ou en présentiel', 'Comprendre les familles de produits, les usages, les précautions et l’orientation responsable des clients.'],
    ['vente-en-ligne', 'Formation Vente en ligne', 'En ligne', 'Apprendre à vendre sur WhatsApp Business, Facebook, Instagram et TikTok avec une méthode simple.'],
    ['business-reseau', 'Formation Business & Réseau', 'En groupe ou en individuel', 'Structurer son activité, suivre les prospects et comprendre les conditions d’une vente en réseau. Aucun revenu ni commission n’est garanti. Les frais, obligations et conditions d’adhésion à un réseau doivent être remis séparément avant tout engagement.'],
    ['communication-digitale', 'Formation Communication Digitale', 'Atelier pratique', 'Créer des contenus, organiser un calendrier et améliorer sa présence professionnelle en ligne.'],
];
$courseItems = [];
foreach ($courses as $index => [$slug, $name, $format, $description]) {
    $courseItems[] = [
        '@type' => 'ListItem',
        'position' => $index + 1,
        'item' => [
            '@type' => 'Course',
            'name' => $name,
            'description' => $description,
            'url' => edigit_url('formations#' . $slug),
            'provider' => ['@id' => edigit_url('/') . '#organization'],
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => '4 formations en vente en ligne, communication et produits Bzzworld | E-Digit Shop',
        'description' => 'Comparez les objectifs et les formats de nos quatre formations. Choisissez votre parcours en vente en ligne, communication digitale, réseau ou produits Bzzworld.',
        'keywords' => 'formations digitales, formation vente en ligne, formation Bzzworld, formation business, E-Digit Shop',
        'path' => 'formations',
        'structuredData' => [
            edigit_breadcrumb_schema(['Accueil' => '/', 'Formations' => 'formations']),
            ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Formations E-Digit Shop', 'url' => edigit_url('formations'),
             'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $courseItems]],
        ],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css"><link rel="stylesheet" href="css/font-awesome.min.css" type="text/css"><link rel="stylesheet" href="css/elegant-icons.css" type="text/css"><link rel="stylesheet" href="css/slicknav.min.css" type="text/css"><link rel="stylesheet" href="css/style.css?v=20261108-world1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./index.php">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li class="active"><a href="./consultation.php">Formation &amp; Consultation</a></li><li><a href="./a-propos.php">À propos</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <div class="breadcrumb-option"><div class="container"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span>Formations</span></div></div></div>
    <main><section class="legal-hero"><div class="container"><span class="consultation-kicker">Formations digitales</span><h1>Quelle formation E-Digit Shop choisir ?</h1><p>Choisissez une formation pour mieux comprendre les produits, vendre en ligne, structurer votre activité ou améliorer votre communication digitale.</p></div></section>
    <section class="legal-content spad"><div class="container"><div class="row">
        <div class="col-12">
            <nav class="legal-card" aria-label="Sommaire des formations">
                <h2>Comparer les quatre formations</h2>
                <ul>
                    <?php foreach ($courses as [$slug, $name, $format]): ?>
                    <li><a href="<?= htmlspecialchars(edigit_url('formations#' . $slug)) ?>"><?= htmlspecialchars($name) ?></a> (<?= htmlspecialchars($format) ?>)</li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
        <?php foreach ($courses as [$slug, $name, $format, $description]): ?>
        <div class="col-md-6">
            <article class="legal-card" id="<?= htmlspecialchars($slug) ?>">
                <h2><?= htmlspecialchars($name) ?></h2>
                <p><?= htmlspecialchars($description) ?></p>
                <p>Format proposé : <?= htmlspecialchars($format) ?>.</p>
            </article>
        </div>
        <?php endforeach; ?>
        <div class="col-lg-12"><article class="legal-card"><h2>Avant votre inscription</h2><p>Demandez le programme, le tarif total, les dates, le format et les conditions de report ou d’annulation. Une formation ne garantit ni emploi, ni titre reconnu, ni résultat financier. Consultez les <a href="./conditions-vente.php">conditions de vente</a>.</p><a class="site-btn" href="./consultation#formation">Consulter les tarifs et demander une formation</a></article></div>
    </div></div></section></main>
    <footer class="footer"></footer><script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261108-world1"></script><script src="js/edigit-api.js?v=20260928-security1"></script><script src="js/bzzworld-store.js?v=20261108-world1"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
