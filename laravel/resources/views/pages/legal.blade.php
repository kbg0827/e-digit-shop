<?php

declare(strict_types=1);

$pages = require resource_path('views/data/legal-content.php');

$page = $pages[$legalPage ?? 'mentions'] ?? $pages['mentions'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php \App\Support\Seo::render([
        'title' => $page['title'],
        'description' => $page['description'],
        'path' => $legalPath,
        'structuredData' => [[
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page['heading'],
            'url' => \App\Support\Seo::url($legalPath),
            'isPartOf' => [
                '@id' => \App\Support\Seo::url('/') . '#website',
            ],
        ]],
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">

    @include('partials.store-styles')
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div>
    @include('partials.store-header')
    <div class="breadcrumb-option">
        <div class="container"><div class="row"><div class="col-lg-12"><div class="breadcrumb__links"><a href="./"><i class="fa fa-home"></i> Accueil</a><span><?= htmlspecialchars($page['heading'], ENT_QUOTES, 'UTF-8') ?></span></div></div></div></div>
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
                            <a class="site-btn" href="./contact">Contacter E-Digit shop</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
    @include('partials.store-footer')
    <script src="js/jquery-3.7.1.min.js"></script>
    <script src="js/bootstrap-4.6.2.bundle.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/bzzworld-products.js?v=20261108-world1"></script>
    <script src="js/edigit-api.js?v=20260929-laravel1"></script>
    <script src="js/bzzworld-store.js?v=1.7.7"></script>
    <script src="js/main.js?v=1.7.7"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
