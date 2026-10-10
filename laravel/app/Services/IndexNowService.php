<?php

namespace App\Services;

use App\Support\Seo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class IndexNowService
{
    public function notifyCatalogChange(array $before, array $after, array $beforeCategories = [], array $afterCategories = []): void
    {
        if (! $this->enabled()) {
            return;
        }

        $beforeById = array_column($before, null, 'id');
        $afterById = array_column($after, null, 'id');
        $urls = [];

        foreach (array_unique(array_merge(array_keys($beforeById), array_keys($afterById))) as $id) {
            $old = $beforeById[$id] ?? null;
            $new = $afterById[$id] ?? null;
            if ($old === $new) {
                continue;
            }

            foreach ([$old, $new] as $product) {
                if (! is_array($product) || ! ($product['active'] ?? false)) {
                    continue;
                }

                $productUrl = Seo::productUrl($product);
                $categoryUrl = Seo::url('categorie/'.rawurlencode((string) ($product['category'] ?? '')));
                $urls[$productUrl] = true;
                $urls[$categoryUrl] = true;
            }
        }

        $oldCategoryLabels = array_column($beforeCategories, 'label', 'id');
        $newCategoryLabels = array_column($afterCategories, 'label', 'id');
        foreach (array_unique(array_merge(array_keys($oldCategoryLabels), array_keys($newCategoryLabels))) as $categoryId) {
            if (($oldCategoryLabels[$categoryId] ?? null) === ($newCategoryLabels[$categoryId] ?? null)) {
                continue;
            }

            $publishedProducts = array_filter(array_merge($before, $after), static fn (array $product): bool => ($product['active'] ?? false)
                && ($product['category'] ?? '') === $categoryId);
            if ($publishedProducts === []) {
                continue;
            }

            $urls[Seo::url('categorie/'.rawurlencode((string) $categoryId))] = true;
            foreach ($publishedProducts as $product) {
                $urls[Seo::productUrl($product)] = true;
            }
        }

        if ($urls === []) {
            return;
        }

        $urls[Seo::url('/')] = true;
        $urls[Seo::url('boutique')] = true;
        $this->submit(array_keys($urls));
    }

    private function enabled(): bool
    {
        return app()->environment('production')
            && filter_var(config('seo.indexnow_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    private function submit(array $urls): void
    {
        $siteUrl = Seo::url('/');
        $parts = parse_url($siteUrl);
        $key = (string) config('seo.indexnow_key', '');
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['port'])
            || ! preg_match('/^[a-zA-Z0-9-]{8,128}$/D', $key)
            || ! is_file(public_path($key.'.txt')) || trim((string) file_get_contents(public_path($key.'.txt'))) !== $key) {
            Log::warning('IndexNow : URL du site ou fichier de vérification invalide.');

            return;
        }

        try {
            $response = Http::timeout(5)->withoutRedirecting()->post('https://api.indexnow.org/indexnow', [
                'host' => $parts['host'],
                'key' => $key,
                'keyLocation' => Seo::url($key.'.txt'),
                'urlList' => $urls,
            ]);
            if (! in_array($response->status(), [200, 202], true)) {
                Log::warning('IndexNow : envoi refusé.', ['status' => $response->status(), 'url_count' => count($urls)]);
            }
        } catch (\Throwable $exception) {
            Log::warning('IndexNow : envoi impossible.', ['error' => $exception->getMessage(), 'url_count' => count($urls)]);
        }
    }
}
