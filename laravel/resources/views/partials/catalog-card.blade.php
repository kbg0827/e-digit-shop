@php
    $catalogName = (string) ($catalogProduct['name'] ?? '');
    $catalogImage = \App\Support\Seo::productImage($catalogProduct);
    $catalogHasProductImage = trim((string) ($catalogProduct['image'] ?? '')) !== '';
    $catalogImagePath = preg_replace('#^\./#', '', $catalogImage) ?? $catalogImage;
    $catalogOptimizedBase = preg_replace('#^img/products/(.+)\.jpe?g$#i', 'img/products/optimized/$1', $catalogImagePath);
    $catalogHasOptimizedImage = $catalogOptimizedBase !== $catalogImagePath
        && is_file(public_path($catalogOptimizedBase . '-320.webp'))
        && is_file(public_path($catalogOptimizedBase . '-640.webp'))
        && is_file(public_path($catalogOptimizedBase . '-960.webp'));
    $catalogImageSource = $catalogHasOptimizedImage ? $catalogOptimizedBase . '-640.webp' : $catalogImage;
    $catalogShort = trim((string) ($catalogProduct['short'] ?? ''));
@endphp
<div class="{{ $columnClass ?? 'col-lg-4 col-md-6' }}">
    <article class="product__item bzz-product-card">
        <a class="product__item__pic bzz-product-media" href="{{ \App\Support\Seo::productUrl($catalogProduct) }}" aria-label="Voir {{ $catalogName }}">
            <span class="bzz-card-placeholder">
                <img src="{{ $catalogImageSource }}"
                     @if($catalogHasOptimizedImage)
                     srcset="{{ $catalogOptimizedBase }}-320.webp 320w, {{ $catalogOptimizedBase }}-640.webp 640w, {{ $catalogOptimizedBase }}-960.webp 960w"
                     sizes="(max-width: 575px) 90vw, (max-width: 991px) 45vw, 30vw"
                     width="640" height="640"
                     @endif
                     alt="{{ $catalogHasProductImage ? $catalogName : 'Logo E-Digit Shop' }}"
                     loading="lazy" decoding="async">
            </span>
            <span class="bzz-product-quick">Voir le détail</span>
        </a>
        <div class="product__item__text">
            <h3><a href="{{ \App\Support\Seo::productUrl($catalogProduct) }}">{{ $catalogName }}</a></h3>
            @if($catalogShort !== '')
                <p class="bzz-product-short">{{ $catalogShort }}</p>
            @endif
            <div class="bzz-product-bottom">
                <div class="product__price">{{ \App\Support\Seo::productPriceLabel($catalogProduct) }}</div>
                <a class="bzz-product-action bzz-product-action--detail" href="{{ \App\Support\Seo::productUrl($catalogProduct) }}">Voir la fiche</a>
            </div>
        </div>
    </article>
</div>
