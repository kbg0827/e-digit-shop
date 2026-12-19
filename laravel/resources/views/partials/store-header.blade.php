<div class="offcanvas-menu-overlay"></div>
<div class="offcanvas-menu-wrapper" id="store-menu" inert>
    <button type="button" class="offcanvas__close" aria-label="Fermer le menu">+</button>
    <div class="offcanvas__logo"><a href="{{ route('home') }}"><img src="{{ asset('img/brand/e-digit-logo-wide.png') }}" alt="E-Digit Shop"></a></div>
    <div id="mobile-menu-wrap"></div>
    <div class="offcanvas__auth"></div>
</div>
<header class="header bzz-header">
    <div class="container-fluid">
        <div class="row">
            <div class="header__logo">
                <a href="{{ route('home') }}" class="bzz-logo bzz-logo--image"><img src="{{ asset('img/brand/e-digit-logo-wide.png') }}" alt="E-Digit Shop"></a>
            </div>
            <nav class="header__menu" aria-label="Navigation principale">
                <ul>
                    <li @class(['active' => request()->routeIs('home')])><a href="{{ route('home') }}">Accueil</a></li>
                    <li @class(['bzz-shop-menu', 'active' => request()->routeIs('shop', 'category', 'product', 'legacy.product', 'cart', 'checkout')])>
                        <a href="{{ route('shop') }}">Boutique <i class="fa fa-angle-down" aria-hidden="true"></i></a>
                        <ul class="dropdown">
                            <li><a href="{{ route('shop') }}">Tous les produits</a></li>
                            @foreach (['nutrition' => 'Nutrition', 'beauty' => 'Beauty', 'living' => 'Living', 'packs' => 'Packs', 'ventes-details' => 'Ventes détails'] as $categorySlug => $label)
                                <li><a href="{{ route('category', $categorySlug) }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                    <li @class(['active' => request()->routeIs('consultation', 'formations', 'consultations', 'ebooks')])><a href="{{ route('consultation') }}">Formation &amp; Consultation</a></li>
                    <li @class(['bzz-menu-wellness', 'active' => request()->routeIs('wellness.*')])><a href="{{ route('wellness.programs') }}">Programme Bien-être</a></li>
                    <li @class(['active' => request()->routeIs('about')])><a href="{{ route('about') }}">À propos</a></li>
                    <li @class(['active' => request()->routeIs('contact')])><a href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </nav>
            <div class="header__right">
                <div class="header__right__auth">
                    <a href="{{ route('account') }}">Compte</a>
                    <a href="{{ route('cart') }}">Panier</a>
                    <a class="bzz-header-appointment" href="{{ route('consultation') }}#prendre-rendez-vous">Prendre rendez-vous</a>
                </div>
            </div>
        </div>
        <button type="button" class="canvas__open" aria-label="Ouvrir le menu" aria-controls="store-menu" aria-expanded="false"><i class="fa fa-bars" aria-hidden="true"></i></button>
    </div>
</header>
