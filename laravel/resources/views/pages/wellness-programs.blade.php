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
    <link rel="stylesheet" href="{{ asset('css/style.css?v=20261216-wellness1') }}">
    <link rel="stylesheet" href="{{ asset('css/wellness-programs.css?v=20261216-wellness1') }}">
</head>
<body class="wellness-page">
    <a class="wellness-skip-link" href="#main-content">Aller au contenu principal</a>
    <header class="header wellness-header">
        <div class="container">
            <a class="wellness-brand" href="{{ route('home') }}">E-Digit Shop</a>
            <nav aria-label="Navigation principale">
                <a href="{{ route('home') }}">Accueil</a>
                <a href="{{ route('shop') }}">Boutique</a>
                <a href="{{ route('wellness.programs') }}" aria-current="page">Programme Bien-être</a>
                <a href="{{ route('contact') }}">Contact</a>
            </nav>
        </div>
    </header>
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
                                <img src="{{ asset($program['image']) }}" alt="{{ $program['imageAlt'] }}" loading="lazy" width="768" height="768">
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
            <aside class="wellness-notice" aria-labelledby="wellness-notice-title">
                <h2 id="wellness-notice-title">Information importante</h2>
                <p>Les objectifs, bénéfices et indications de prise mentionnés sur ces pages sont rapportés à partir des supports transmis. Ils ne sont pas vérifiés ni validés médicalement par E-Digit Shop, ne garantissent aucun résultat et ne remplacent pas l’avis d’un professionnel de santé.</p>
                <p>Avant toute restriction alimentaire, période de jeûne ou utilisation d’un complément, demandez un avis médical personnalisé, en particulier en cas de maladie, de traitement, de grossesse ou d’allaitement.</p>
            </aside>
        </section>
    </main>
    <footer class="wellness-footer">
        <div class="container">
            <p>E-Digit Shop · Kinshasa, RDC</p>
            <p><a href="{{ route('home') }}">Accueil</a> · <a href="{{ route('contact') }}">Contact</a> · <a href="{{ route('legal.confidentialite') }}">Confidentialité</a></p>
        </div>
    </footer>
    <script src="{{ asset('js/bzzworld-products.js?v=20261108-world1') }}"></script>
    <script src="{{ asset('js/edigit-api.js?v=20260929-laravel1') }}"></script>
    <script src="{{ asset('js/bzzworld-store.js?v=20261216-wellness1') }}"></script>
    <script src="{{ asset('js/main.js?v=20260928-security1') }}"></script>
</body>
</html>
