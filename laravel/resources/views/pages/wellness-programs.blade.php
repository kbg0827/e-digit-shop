<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php \App\Support\Seo::render([
        'title' => 'Programme Bien-être | E-Digit Shop',
        'description' => 'Découvrez les parcours bien-être SilvieNaNa, ALPHA VMAX et ALPHA META, leurs durées, leurs supports et les informations utiles avant de vous renseigner.',
        'keywords' => 'programme bien-être, SilvieNaNa, ALPHA VMAX, ALPHA META, E-Digit Shop',
        'path' => 'programme-bien-etre',
        'structuredData' => [[
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Programmes Bien-être E-Digit Shop',
            'itemListElement' => array_map(static fn (array $program, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $program['name'],
                'url' => \App\Support\Seo::url('programme-bien-etre/'.$program['slug']),
            ], $programs, array_keys($programs)),
        ]],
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
        <div class="container"><div class="breadcrumb__links"><a href="{{ route('home') }}"><i class="fa fa-home"></i> Accueil</a><span>Programme Bien-être</span></div></div>
    </div>
    <main id="main-content" class="wellness-main" tabindex="-1">
        <section class="wellness-hero" aria-labelledby="wellness-title">
            <div class="container">
                <p class="wellness-eyebrow">E-Digit Shop · Parcours et supports</p>
                <h1 id="wellness-title">Programme Bien-être</h1>
                <p class="wellness-lead">Explorez les parcours présentés par E-Digit Shop, prenez connaissance de leur durée et de leur contenu, puis contactez-nous pour obtenir des précisions.</p>
            </div>
        </section>
        <section class="wellness-catalog container" aria-label="Programmes disponibles">
            @if (count($programs) > 0)
                <div class="wellness-grid">
                    @foreach ($programs as $program)
                        <article class="wellness-card">
                            <a class="wellness-card__image-link" href="{{ route('wellness.program', ['slug' => $program['slug']]) }}">
                                <img src="{{ asset($program['image']) }}" alt="{{ $program['imageAlt'] }}" loading="lazy">
                            </a>
                            <div class="wellness-card__body">
                                <p class="wellness-duration">{{ $program['duration'] }}</p>
                                <h2>{{ $program['name'] }}</h2>
                                <p>{{ $program['summary'] }}</p>
                                <a class="wellness-button" href="{{ route('wellness.program', ['slug' => $program['slug']]) }}" aria-label="En savoir plus sur {{ $program['name'] }}">En savoir plus <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="wellness-empty">Les programmes sont momentanément indisponibles. Merci de revenir plus tard.</p>
            @endif
        </section>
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
