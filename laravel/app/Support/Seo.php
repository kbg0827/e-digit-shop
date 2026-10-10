<?php

namespace App\Support;

use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class Seo
{
    public static function productSearchNames(array $product): array
    {
        return match ((string) ($product['id'] ?? '')) {
            'alphameta', 'alpha-meta' => ['AlphaMeta'],
            'alphavmax', 'alpha-vmax' => ['Alpha V Max'],
            'zenbru', 'cafe-zenbru' => ['Café ZenBru', 'ZenBru café'],
            'minoseed' => ['savon Minoseed'],
            'alphaspin', 'alphaspin-ultra' => ['Alpha Spin Ultra'],
            'alpha-blossom' => ['AlphaBlossom'],
            default => [],
        };
    }

    public static function isDigitalGuide(array $product): bool
    {
        return ($product['category'] ?? '') === 'ebooks'
            || preg_match('/^(?:ebook|pdf)\s*-/iu', (string) ($product['name'] ?? '')) === 1;
    }

    public static function categoryCopy(string $id, string $label): array
    {
        return match ($id) {
            'beauty' => ['title' => 'Beauté et hygiène BZZWORLD à Kinshasa', 'description' => 'Protections intimes Angel Moon, savon Minoseed, dentifrice Ezeno et parfum Evador : consultez les prix et les fiches du catalogue E-Digit Shop.'],
            'nutrition' => ['title' => 'Nutrition BZZWORLD : prix à Kinshasa', 'description' => 'Découvrez Alpha Meta, Alpha VMax et le café ZenBru. Composition, prix en RDC et précautions figurent dans les fiches disponibles chez E-Digit Shop.'],
            'living' => ['title' => 'Confort du sommeil et accessoires BZZWORLD à Kinshasa', 'description' => 'Comparez les fiches iSMART S3, oreiller iSMART S3 Pillow et accessoires AlphaSpin. Prix et disponibilité à confirmer avant votre commande.'],
            'packs' => ['title' => 'Packs BZZWORLD : prix et devis à Kinshasa', 'description' => 'Consultez les packs Silver, Platinum, Diamond et Diamond Force du catalogue. Demandez la composition et le devis avant de commander.'],
            'formations' => ['title' => 'Formations digitales et supports à Kinshasa', 'description' => 'Vente en ligne, communication digitale, produits BZZWORLD et supports pratiques : consultez les fiches, les tarifs et les modalités avec E-Digit Shop.'],
            'ebooks' => ['title' => 'Ebooks création de contenu et e-commerce en RDC', 'description' => 'Photo, vidéo, montage, community management et vente en ligne : retrouvez les guides E-Digit Shop, leurs descriptions et leurs prix.'],
            default => ['title' => $label.' à Kinshasa', 'description' => 'Consultez les prix et les fiches '.$label.' chez E-Digit Shop à Kinshasa avant de commander en RDC.'],
        };
    }

    public static function url(string $path = ''): string
    {
        $root = rtrim((string) config('seo.site_url', config('app.url')), '/');
        $path = preg_replace('#^\./#', '', trim($path)) ?? $path;

        if ($path === '' || $path === '/' || $path === 'index.php' || $path === '/index.php') {
            return $root.'/';
        }

        return $root.'/'.ltrim($path, '/');
    }

    public static function asset(string $path): string
    {
        return self::url($path);
    }

    public static function slug(string $value): string
    {
        $slug = Str::slug($value);

        return $slug !== '' ? $slug : 'produit';
    }

    public static function productUrl(array $product): string
    {
        return self::url('produit/'.rawurlencode((string) ($product['slug'] ?? self::slug((string) ($product['name'] ?? $product['id'] ?? 'produit')))));
    }

    public static function productImage(array $product): string
    {
        $image = trim((string) ($product['image'] ?? ''));
        if (preg_match('#^(?:\./)?img/[a-zA-Z0-9_./%-]+\.(?:png|jpe?g|webp|gif|svg|ico)$#D', $image) && ! str_contains(rawurldecode($image), '..')) {
            return $image;
        }

        if (str_starts_with($image, 'https://') && filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        return 'img/logo.png';
    }

    public static function productPriceLabel(array $product): string
    {
        $price = $product['prices']['rdc'] ?? $product['price'] ?? null;
        $currency = trim((string) ($product['priceCurrencyLabel'] ?? $product['priceCurrency'] ?? ''));
        if (is_numeric($price) && $currency !== '') {
            return number_format((float) $price, fmod((float) $price, 1) === 0.0 ? 0 : 2, ',', ' ').' '.$currency;
        }

        return trim((string) ($product['priceLabel'] ?? 'Prix sur demande')) ?: 'Prix sur demande';
    }

    public static function breadcrumb(array $items): array
    {
        $position = 1;
        $elements = [];
        foreach ($items as $name => $path) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => (string) $name,
                'item' => self::url((string) $path),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    public static function nonce(): string
    {
        $nonce = request()->attributes->get('csp_nonce');
        if (! is_string($nonce)) {
            $nonce = base64_encode(random_bytes(24));
            request()->attributes->set('csp_nonce', $nonce);
        }

        return $nonce;
    }

    public static function jsonLd(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public static function render(array $seo, bool $skipBase = false): void
    {
        echo view('partials.seo', ['seo' => $seo, 'skipBase' => $skipBase])->render();
    }

    public static function page(string $view, array $data = [], int $status = 200): Response
    {
        return response()->view($view, $data, $status);
    }

    public static function baseStructuredData(): array
    {
        $root = self::url('/');
        $logo = self::url('img/icons/icon-512.png');
        $address = [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Avenue de la Gombe N°03 bis, Commune de la Gombe, en face du Lycée français',
            'addressLocality' => 'Kinshasa',
            'addressCountry' => 'CD',
        ];

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                '@id' => $root.'#organization',
                'name' => 'E-Digit Shop',
                'url' => $root,
                'logo' => $logo,
                'email' => 'centreeaide@gmail.com',
                'telephone' => '+243849268413',
                'address' => $address,
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'LocalBusiness',
                '@id' => $root.'#localbusiness',
                'name' => 'E-Digit Shop',
                'url' => $root,
                'image' => $logo,
                'logo' => $logo,
                'telephone' => '+243849268413',
                'email' => 'centreeaide@gmail.com',
                'address' => $address,
                'areaServed' => ['@type' => 'Country', 'name' => 'République démocratique du Congo'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $root.'#website',
                'name' => 'E-Digit Shop',
                'url' => $root,
                'publisher' => ['@id' => $root.'#organization'],
                'inLanguage' => 'fr',
            ],
        ];
    }
}
