@php($titre = isset($fiche) ? $fiche['nom'].' · '.$fiche['jours'].' jours' : 'Programmes Bien-être')
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <base href="/">
    <?php \App\Support\Seo::render([
        'title' => $titre.' | E-Digit Shop',
        'description' => $titre.' : présentation et renseignements auprès de E-Digit Shop.',
        'path' => isset($slug) ? 'bien-etre/'.$slug : 'bien-etre',
    ]); ?>
    <link rel="stylesheet" href="css/fonts-local.css?v=20260928-security1">
    <link rel="stylesheet" href="css/bootstrap-4.6.2.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css?v=20261108-world1" type="text/css">
    <link rel="stylesheet" href="css/site-motion.css?v=20260924-motion1" type="text/css">
</head>
<body class="legal-page">
    <div id="preloder"><div class="loader"></div></div>
    <div class="offcanvas-menu-overlay"></div><div class="offcanvas-menu-wrapper"><div class="offcanvas__close">+</div><ul class="offcanvas__widget"></ul><div class="offcanvas__logo"><a href="./">E-Digit Shop</a></div><div id="mobile-menu-wrap"></div><div class="offcanvas__auth"></div></div>
    <header class="header"><div class="container-fluid"><div class="row"><div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="./"><img src="img/logo.png" alt="E-Digit Shop"></a></div></div><div class="col-xl-6 col-lg-7"><nav class="header__menu"><ul><li><a href="./">Accueil</a></li><li><a href="./boutique">Boutique</a></li><li><a href="./consultation">Formation &amp; Consultation</a></li><li class="active"><a href="./a-propos">À propos</a></li><li><a href="./contact">Contact</a></li></ul></nav></div><div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div></div><div class="canvas__open"><i class="fa fa-bars"></i></div></div></header>
    <main>
        <section class="legal-hero"><div class="container">
            <nav aria-label="Fil d’Ariane"><a href="/">Accueil</a>@isset($fiche) · <a href="/bien-etre">Bien-être</a>@endisset</nav>
            <h1>{{ $titre }}</h1>
        </div></section>
        <section class="legal-content spad"><div class="container">
            @isset($fiche)
                <article class="legal-card"><h2>Présentation du programme</h2>
                    <p>Ce programme de {{ $fiche['jours'] }} jours est proposé avec {{ $fiche['produit'] }}.</p>
                    <p>Pour connaître son déroulement et ses modalités, contactez E-Digit Shop sur WhatsApp.</p>
                    <a class="site-btn" href="https://wa.me/243991768556?text={{ rawurlencode('Bonjour, je souhaite en savoir plus sur le programme '.$fiche['nom'].' de '.$fiche['jours'].' jours.') }}">En savoir plus</a>
                </article>
            @else
                <div class="row">
                @foreach(config('bien-etre') as $cle => $programme)
                    <div class="col-md-6"><article class="legal-card">
                        <h2>{{ $programme['nom'] }}</h2><p>{{ $programme['jours'] }} jours avec {{ $programme['produit'] }}</p>
                        <a href="{{ route('wellness.show', $cle) }}">Consulter la fiche {{ $programme['nom'] }}</a>
                    </article></div>
                @endforeach
                </div>
            @endisset
        </div></section>
    </main>
    <footer class="footer"></footer>
    <script src="js/jquery-3.7.1.min.js"></script><script src="js/bootstrap-4.6.2.bundle.min.js"></script><script src="js/jquery.slicknav.js"></script><script src="js/bzzworld-products.js?v=20261108-world1"></script><script src="js/edigit-api.js?v=20260929-laravel1"></script><script src="js/bzzworld-store.js?v=20261108-world1"></script><script src="js/main.js?v=20260928-security1"></script>
    <script src="js/site-motion.js?v=20260928-security1" defer></script>
</body>
</html>
