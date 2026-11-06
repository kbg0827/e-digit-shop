<?php

declare(strict_types=1);

require_once __DIR__ . '/seo.php';
$pages = require __DIR__ . '/legal-content-data.php';

$page = $pages[$legalPage ?? 'mentions'] ?? $pages['mentions'];
$legalPath = preg_replace('/\.php$/', '', basename($_SERVER['SCRIPT_NAME'] ?? 'mentions-legales.php'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php edigit_render_seo([
        'title' => $page['title'],
        'description' => $page['description'],
        'path' => $legalPath,
        'structuredData' => [[
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page['heading'],
            'url' => edigit_url($legalPath),
            'isPartOf' => [
                '@id' => edigit_url('/') . '#website',
            ],
        ]],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261106-promotions1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div>
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="./index.php">E-Digit shop</a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>
    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./index.php">E-Digit shop</a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./index.php">Accueil</a></li><li><a href="./shop.php">Boutique</a></li><li><a href="./consultation.php">Formation &amp; Consultation</a></li><li><a href="./contact.php">Contact</a></li></ul></nav></div>
                <div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>
    <div class="breadcrumb-option">
        <div class="container"><div class="row"><div class="col-lg-12"><div class="breadcrumb__links"><a href="./index.php"><i class="fa fa-home"></i> Accueil</a><span><?= htmlspecialchars($page['heading'], ENT_QUOTES, 'UTF-8') ?></span></div></div></div></div>
    </div>
    <main>
        <section class="legal-hero">
            <div class="container">
                <span class="consultation-kicker">Informations E-Digit</span>
                <h1><?= htmlspecialchars($page['heading'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars($page['lead'], ENT_QUOTES, 'UTF-8') ?></p>
                <span class="legal-updated">Dernière mise à jour : 28 septembre 2026</span>
            </div>
        </section>
        <section class="legal-content spad">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-9">
                        <?php foreach ($page['sections'] as $section): ?>
                            <article class="legal-card">
                                <h2><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <?= $section['html'] ?>
                            </article>
                        <?php endforeach; ?>
                        <div class="legal-contact">
                            <strong>Une question ?</strong>
                            <a class="site-btn" href="./contact.php">Contacter E-Digit shop</a>
                        </div>
                    </div>
                </div>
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
