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
    @include('partials.store-styles')
    <link rel="stylesheet" href="{{ asset('css/wellness-programs.css?v=1.7.7') }}">
</head>
<body class="wellness-page">
    <a class="wellness-skip-link" href="#main-content">Aller au contenu principal</a>
    <div id="preloder"><div class="loader"></div></div>
    @include('partials.store-header')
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
                    <img src="{{ asset($program['image']) }}" alt="{{ $program['imageAlt'] }}" width="1022" height="1118">
                </figure>
            </header>

            @php
                $silvieSource = $program['slug'] === 'silvienana' ? require resource_path('views/data/silvienana.php') : null;
            @endphp
            @if (! $silvieSource || $program['description'] !== $program['summary'] || count($program['benefits']) || count($program['objectives']) || count($program['recommendations']) || count($program['supportProducts']) || $program['schedule'] != $silvieSource['slides'] || $program['gallery'] != $silvieSource['gallery'])
                <section class="wellness-detail__section" aria-labelledby="program-description-title">
                    <h2 id="program-description-title">Présentation du programme</h2>
                    <p>{!! nl2br(e($program['description'])) !!}</p>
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

                @if (count($program['schedule']) && $program['schedule'] != ($silvieSource['slides'] ?? []))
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

                @if (count($program['gallery']) && $program['gallery'] != ($silvieSource['gallery'] ?? []))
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
            @endif

            @if ($program['slug'] === 'silvienana')
                <details class="wellness-detail__section wellness-poster-transcript">
                    <summary>Transcription complète de l’affiche SilvieNaNa</summary>
                    <div class="wellness-poster-transcript__content">
                        <h2>Programme SilvieNaNa</h2>
                        <p>Jeûne Intermittent &amp; Activation de l’Autophagie</p>
                        <p>Retrouver son Bien-Être &amp; sa Jeunesse</p>
                        <p>en 28 jours avec Alpha Meta</p>
                        <h3>Programme de 28 jours</h3>
                        <ul class="wellness-list">
                            <li>12 sachets Alpha Meta / Jour</li>
                            <li>1 repas Bio. / jour</li>
                            <li>3L d’eau structurée / jour</li>
                        </ul>
                        <h3>Fenêtre de Jeûne</h3>
                        <p>16 h – 18 h (Exemple : 20 h – 12 h)</p>
                        <p>Favorise l’autophagie et la régénération cellulaire</p>
                        <h3>NOTE</h3>
                        <ul class="wellness-list">
                            <li>10 boîtes Alpha Meta pour le programme de 28 jours</li>
                            <li>Si nécessaire boire des jus &amp; potages naturels</li>
                            <li>Faire 30min – 1h d’activité physique à son rythme</li>
                            <li>Eviter les viandes rouge</li>
                        </ul>
                        <p>Dr Taila Wenie</p>
                        <p>3H LifeStyle | Healthy. Happy. Harmony</p>
                    </div>
                </details>
                <section class="wellness-detail__section wellness-slide-section" aria-labelledby="silvienana-slides-title">
                    <h2 id="silvienana-slides-title">Les 12 diapositives du programme SilvieNaNa</h2>
                    <p>Transcription et visuels originaux, dans l’ordre du document source.</p>
                    <nav class="wellness-slide-nav" aria-label="Sommaire des diapositives SilvieNaNa">
                        <ol>
                            @foreach ($silvieSource['slides'] as $index => $slide)
                                <li><a href="#silvienana-slide-{{ $index + 1 }}">Diapositive {{ $index + 1 }} : {{ $slide['title'] }}</a></li>
                            @endforeach
                        </ol>
                    </nav>
                    <div class="wellness-slides">
                        @foreach ($silvieSource['slides'] as $index => $slide)
                            <article class="wellness-slide" id="silvienana-slide-{{ $index + 1 }}" tabindex="-1" aria-labelledby="silvienana-slide-title-{{ $index + 1 }}">
                                <div class="wellness-slide__copy">
                                    <p class="wellness-slide__number">Diapositive {{ $index + 1 }} sur {{ count($silvieSource['slides']) }}</p>
                                    <h3 id="silvienana-slide-title-{{ $index + 1 }}">{{ $slide['title'] }}</h3>
                                    <p class="wellness-slide__transcript">{{ $slide['description'] }}</p>
                                </div>
                                @if (isset($silvieSource['gallery'][$index]))
                                    <figure class="wellness-slide__visual">
                                        <img src="{{ asset($silvieSource['gallery'][$index]['image']) }}" alt="{{ $silvieSource['gallery'][$index]['alt'] }}" width="1022" height="1022" loading="lazy" decoding="async">
                                    </figure>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="wellness-detail__actions">
                <a class="wellness-button" href="https://wa.me/243991768556?text={{ rawurlencode('Bonjour, je souhaite obtenir davantage d’informations sur le programme '.$program['name'].'.') }}">En savoir plus sur WhatsApp</a>
                <a class="wellness-back" href="{{ route('wellness.programs') }}">Retour à tous les programmes</a>
            </div>
        </article>
    </main>
    @include('partials.store-footer')
    <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap-4.6.2.bundle.min.js') }}"></script>
    <script src="{{ asset('js/jquery.slicknav.js') }}"></script>
    <script src="{{ asset('js/bzzworld-products.js?v=20261108-world1') }}"></script>
    <script src="{{ asset('js/edigit-api.js?v=20260929-laravel1') }}"></script>
    <script src="{{ asset('js/bzzworld-store.js?v=1.7.7') }}"></script>
    <script src="{{ asset('js/main.js?v=1.7.7') }}"></script>
    <script src="{{ asset('js/site-motion.js?v=20261216-wellness5') }}" defer></script>
</body>
</html>
