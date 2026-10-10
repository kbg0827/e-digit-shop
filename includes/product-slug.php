<?php

declare(strict_types=1);

function edigit_product_slug(array $product): string
{
    static $seedSlugs = null;
    if ($seedSlugs === null) {
        $seedSlugs = [];
        if (function_exists('load_seed_catalog')) {
            foreach (load_seed_catalog()['products'] ?? [] as $seedProduct) {
                $id = (string) ($seedProduct['id'] ?? '');
                $name = (string) ($seedProduct['name'] ?? '');
                if ($id !== '' && $name !== '') {
                    // Preserve the original public slug when an administrator edits a seeded product name.
                    $seedSlugs[$id] = slugify(str_replace(["'", '’'], '', $name));
                }
            }
        }
    }

    $id = (string) ($product['id'] ?? '');
    if (isset($seedSlugs[$id])) {
        return $seedSlugs[$id];
    }

    // An existing product ID remains stable when its display name changes.
    return $id !== ''
        ? slugify($id)
        : slugify(str_replace(["'", '’'], '', (string) ($product['name'] ?? 'produit')));
}
