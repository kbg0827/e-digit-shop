<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php \App\Support\Seo::render([
        'title' => $program['name'].' — '.$program['duration'].' | Programme Bien-être E-Digit Shop',
        'description' => $program['summary'],
        'keywords' => $program['name'].', programme bien-être, E-Digit Shop',
        'path' => 'programme-bien-etre/'.$program['slug'],
        'image' => \App\Support\Seo::asset($program['image']),
        'structuredData' => [
            \App\Support\Seo::breadcrumb([
                'Accueil' => '/',
                'Programme Bien-être' => 'programme-bien-etre',
                $program['name'] => 'programme-bien-etre/'.$program['slug'],
            ]),
        ],
    ]); ?>
    <link rel="stylesheet" href="{{ asset('css/fonts-local.css?v=20260928-security1') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-4.6.2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css?v=20261216-wellness3') }}">
    <link rel="stylesheet" href="{{ asset('css/wellness-programs.css?v=20261216-wellness3') }}">
</head>
<body class="wellness-page">
    <a class="wellness-skip-link" href="#main-content">Aller au contenu principal</a>
    <div id="preloder"><div class="loader"></div></div>
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__close">+</div>
        <ul class="offcanvas__widget"></ul>
        <div class="offcanvas__logo"><a href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="E-Digit Shop"></a></div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__auth"></div>
    </div>
    <header class="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-3 col-lg-2"><div class="header__logo"><a href="{{ route('home') }}"><img src="{{ asset('img/logo.png') }}" alt="E-Digit Shop"></a></div></div>
                <div class="col-xl-6 col-lg-7"><nav class="header__menu" aria-label="Navigation principale"><ul><li><a href="{{ route('home') }}">Accueil</a></li><li><a href="{{ route('shop') }}">Boutique</a></li><li><a href="{{ route('consultations') }}">Formation &amp; Consultation</a></li><li><a href="{{ route('about') }}">À propos</a></li><li class="active"><a href="{{ route('wellness.programs') }}" aria-current="page">Programme Bien-être</a></li><li><a href="{{ route('contact') }}">Contact</a></li></ul></nav></div>
                <div class="col-lg-3"><div class="header__right"><div class="header__right__auth"></div><ul class="header__right__widget"></ul></div></div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>
    <div class="breadcrumb-option">
        <div class="container"><div class="breadcrumb__links"><a href="{{ route('home') }}"><i class="fa fa-home"></i> Accueil</a><a href="{{ route('wellness.programs') }}">Programme Bien-être</a><span aria-current="page">{{ $program['name'] }}</span></div></div>
    </div>
    <main id="main-content" class="wellness-main" tabindex="-1">
        <article class="wellness-detail container">
            <header class="wellness-detail__hero">
                <div class="wellness-detail__copy">
                    <p class="wellness-eyebrow">Programme Bien-être · {{ $program['duration'] }}</p>
                    <h1>{{ $program['name'] }}</h1>
                    <p class="wellness-lead">{{ $program['summary'] }}</p>
                    <a class="wellness-button" href="https://wa.me/243991768556?text={{ rawurlencode('Bonjour, je souhaite obtenir davantage d’informations sur le programme '.$program['name'].'.') }}">En savoir plus sur WhatsApp</a>
                    <p class="wellness-contact-note">Le message WhatsApp mentionnera automatiquement « {{ $program['name'] }} ».</p>
                </div>
                <figure class="wellness-detail__visual">
                    <img src="{{ asset($program['image']) }}" alt="{{ $program['imageAlt'] }}" width="768" height="768">
                </figure>
            </header>

            <section class="wellness-detail__section" aria-labelledby="program-description-title">
                <h2 id="program-description-title">Présentation du programme</h2>
                <p>{{ $program['description'] }}</p>
            </section>

            @if (count($program['objectives']))
                <section class="wellness-detail__section" aria-labelledby="program-objectives-title">
                    <h2 id="program-objectives-title">Objectifs présentés</h2>
                    <ul class="wellness-list">
                        @foreach ($program['objectives'] as $objective)
                            <li>{{ $objective }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($program['benefits']))
                <section class="wellness-detail__section wellness-detail__section--claims" aria-labelledby="program-benefits-title">
                    <h2 id="program-benefits-title">Bénéfices annoncés sur le support</h2>
                    <p>Les éléments ci-dessous reprennent les affirmations du support transmis ; ils ne constituent pas des effets médicalement établis ni une promesse de résultat.</p>
                    <ul class="wellness-list">
                        @foreach ($program['benefits'] as $benefit)
                            <li>{{ $benefit }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($program['schedule']))
                <section class="wellness-detail__section" aria-labelledby="program-schedule-title">
                    <h2 id="program-schedule-title">Déroulement décrit</h2>
                    <ol class="wellness-timeline">
                        @foreach ($program['schedule'] as $step)
                            <li>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['description'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if (count($program['recommendations']))
                <section class="wellness-detail__section" aria-labelledby="program-recommendations-title">
                    <h2 id="program-recommendations-title">Habitudes et recommandations du support</h2>
                    <ul class="wellness-list">
                        @foreach ($program['recommendations'] as $recommendation)
                            <li>{{ $recommendation }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($program['supportProducts']))
                <section class="wellness-detail__section" aria-labelledby="program-support-title">
                    <h2 id="program-support-title">Produits mentionnés dans le support</h2>
                    <ul class="wellness-tags">
                        @foreach ($program['supportProducts'] as $product)
                            <li>{{ $product }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($program['gallery']))
                <section class="wellness-detail__section" aria-labelledby="program-gallery-title">
                    <h2 id="program-gallery-title">Visuels et supports</h2>
                    <div class="wellness-gallery">
                        @foreach ($program['gallery'] as $visual)
                            <figure>
                                <img src="{{ asset($visual['image']) }}" alt="{{ $visual['alt'] }}" loading="lazy">
                            </figure>
                        @endforeach
                    </div>
                </section>
            @endif

            <aside class="wellness-notice" aria-labelledby="wellness-notice-title">
                <h2 id="wellness-notice-title">Précautions de santé</h2>
                <p>Les objectifs, bénéfices et indications de prise mentionnés sur cette page proviennent du support transmis. E-Digit Shop ne les valide pas médicalement : ils ne constituent ni un avis, ni un diagnostic, ni un traitement et ne garantissent aucun résultat.</p>
                <p>Les restrictions alimentaires, périodes de jeûne et compléments peuvent présenter des contre-indications. Demandez un avis personnalisé à un médecin ou un pharmacien avant de commencer, notamment en cas de maladie, de traitement, de grossesse ou d’allaitement. Ne remplacez pas un traitement par ce programme.</p>
            </aside>

            <div class="wellness-detail__actions">
                <a class="wellness-button" href="https://wa.me/243991768556?text={{ rawurlencode('Bonjour, je souhaite obtenir davantage d’informations sur le programme '.$program['name'].'.') }}">En savoir plus sur WhatsApp</a>
                <a class="wellness-back" href="{{ route('wellness.programs') }}">Retour à tous les programmes</a>
            </div>
        </article>
    </main>
    <footer class="footer"></footer>
    <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap-4.6.2.bundle.min.js') }}"></script>
    <script src="{{ asset('js/jquery.slicknav.js') }}"></script>
    <script src="{{ asset('js/bzzworld-products.js?v=20261108-world1') }}"></script>
    <script src="{{ asset('js/edigit-api.js?v=20260929-laravel1') }}"></script>
    <script src="{{ asset('js/bzzworld-store.js?v=20261216-wellness3') }}"></script>
    <script src="{{ asset('js/main.js?v=20261216-wellness3') }}"></script>
    <script src="{{ asset('js/site-motion.js?v=20261216-wellness3') }}" defer></script>
</body>
</html>
