@php
    $title = (string) ($seo['title'] ?? 'E-Digit Shop');
    $description = (string) ($seo['description'] ?? config('seo.default_description'));
    $keywords = (string) ($seo['keywords'] ?? 'E-Digit Shop, boutique en ligne RDC, produits bien-être RDC, Bzzworld Kinshasa, formations digitales RDC, ebooks, consultations');
    $canonical = (string) ($seo['canonical'] ?? \App\Support\Seo::url((string) ($seo['path'] ?? request()->path())));
    $robots = (string) ($seo['robots'] ?? 'index,follow');
    if (! app()->environment('production') || (request()->is('boutique', 'categorie/*') && request()->query())) {
        $robots = 'noindex,follow';
    }
    $type = (string) ($seo['type'] ?? 'website');
    $image = (string) ($seo['image'] ?? \App\Support\Seo::asset('img/brand/e-digit-brand-hero.png'));
    $ogTitle = (string) ($seo['ogTitle'] ?? $title);
    $ogDescription = (string) ($seo['ogDescription'] ?? $description);
    $twitterCard = (string) ($seo['twitterCard'] ?? 'summary_large_image');
    $structuredData = array_merge(\App\Support\Seo::baseStructuredData(), is_array($seo['structuredData'] ?? null) ? $seo['structuredData'] : []);
    $verification = config('services.google.site_verification');
@endphp
@unless($skipBase)
<base href="{{ \App\Support\Seo::url('/') }}">
@endunless
<meta name="edigit-server-seo" content="1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="{{ $description }}">
<meta name="keywords" content="{{ $keywords }}">
<meta name="robots" content="{{ $robots }}">
@if(is_string($verification) && trim($verification) !== '')
<meta name="google-site-verification" content="{{ trim($verification) }}">
@endif
<link rel="canonical" href="{{ $canonical }}">
@include('partials.favicon')
<link rel="manifest" href="{{ \App\Support\Seo::asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#061225">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="E-Digit Shop">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="{{ $twitterCard }}">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
<meta name="twitter:image" content="{{ $image }}">
<title>{{ $title }}</title>
@foreach($structuredData as $schema)
<script type="application/ld+json" nonce="{{ \App\Support\Seo::nonce() }}">{!! \App\Support\Seo::jsonLd($schema) !!}</script>
@endforeach
<script defer src="{{ \App\Support\Seo::asset('js/pwa.js') }}"></script>
<script defer src="{{ \App\Support\Seo::asset('js/analytics.js?v=20260920') }}"></script>
