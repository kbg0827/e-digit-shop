<?php

namespace Tests\Feature;

use App\Services\IndexNowService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndexNowTest extends TestCase
{
    public function test_public_product_change_and_category_rename_notify_indexnow(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://api.indexnow.org/indexnow' => Http::response('', 202)]);
        app()->detectEnvironment(static fn (): string => 'production');
        config()->set('seo.site_url', 'https://e-digitshop.onlinewebshop.net');
        config()->set('seo.indexnow_enabled', true);
        $service = app(IndexNowService::class);
        $product = ['id' => 'produit-indexnow', 'name' => 'Produit IndexNow', 'slug' => 'produit-indexnow', 'category' => 'nutrition', 'active' => true];

        $service->notifyCatalogChange([], [$product]);
        Http::assertSentCount(1);
        Http::assertSent(static function (Request $request): bool {
            $payload = $request->data();

            return $request->url() === 'https://api.indexnow.org/indexnow'
                && $payload['host'] === 'e-digitshop.onlinewebshop.net'
                && $payload['keyLocation'] === 'https://e-digitshop.onlinewebshop.net/'.$payload['key'].'.txt'
                && in_array('https://e-digitshop.onlinewebshop.net/produit/produit-indexnow', $payload['urlList'], true)
                && in_array('https://e-digitshop.onlinewebshop.net/categorie/nutrition', $payload['urlList'], true)
                && in_array('https://e-digitshop.onlinewebshop.net/boutique', $payload['urlList'], true);
        });

        $service->notifyCatalogChange([$product], [array_replace($product, ['active' => false])]);
        Http::assertSentCount(2);
        $service->notifyCatalogChange([array_replace($product, ['active' => false])], [array_replace($product, ['name' => 'Nom masqué', 'active' => false])]);
        Http::assertSentCount(2);

        $service->notifyCatalogChange([$product], [$product], [['id' => 'nutrition', 'label' => 'Nutrition']], [['id' => 'nutrition', 'label' => 'Bien-être']]);
        Http::assertSentCount(3);
    }

    public function test_local_environment_never_submits(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        config()->set('seo.indexnow_enabled', true);
        app(IndexNowService::class)->notifyCatalogChange([], [
            ['id' => 'test', 'name' => 'Test', 'slug' => 'test', 'category' => 'nutrition', 'active' => true],
        ]);
        Http::assertNothingSent();
    }
}
