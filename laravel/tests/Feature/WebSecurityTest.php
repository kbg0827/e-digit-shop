<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebSecurityTest extends TestCase
{
    public function test_write_requests_require_a_session_token_outside_testing(): void
    {
        $this->app->instance('env', 'local');

        $this->postJson('/api/orders', ['legalAccepted' => false])->assertStatus(419);
        $this->withSession(['_token' => 'known-test-token'])
            ->postJson('/api/orders', ['legalAccepted' => false], ['X-CSRF-TOKEN' => 'different-token'])
            ->assertStatus(419);
        $this->withSession(['_token' => 'known-test-token'])
            ->postJson('/api/orders', ['legalAccepted' => false], ['X-CSRF-TOKEN' => 'known-test-token'])
            ->assertStatus(400)->assertJsonPath('message', 'Vous devez accepter les conditions et la politique de confidentialité.');
    }

    public function test_private_files_are_not_served_from_the_public_directory(): void
    {
        foreach (['/.env', '/composer.json', '/database/database.sqlite', '/php-api/config.php'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_security_headers_and_csrf_token_are_present_on_checkout(): void
    {
        $response = $this->get('/checkout.php')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Cache-Control', 'no-store, private');

        $response->assertSee('name="csrf-token"', false);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $response->headers->get('Content-Security-Policy'));
    }

    public function test_api_rejects_oversized_bodies_before_processing_them(): void
    {
        $this->call('POST', '/api/orders', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], str_repeat('x', 1048577))
            ->assertStatus(413);
        $this->call('POST', '/api/analytics/pageview', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], str_repeat('x', 257))
            ->assertStatus(413);
    }

    public function test_public_pages_include_the_consent_loader_and_allow_only_expected_meta_origins(): void
    {
        $response = $this->get('/cookies')->assertOk();

        $response->assertSee('js/meta-pixel.js?v=20261108-pixel1', false);
        $response->assertSee('1519065654613674');
        $response->assertDontSee('src="https://connect.facebook.net', false);
        $response->assertDontSee('noscript=1', false);
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("https://connect.facebook.net; script-src-attr 'none'", $csp);
        $this->assertStringContainsString("connect-src 'self' https://www.facebook.com https://connect.facebook.net;", $csp);
        $this->assertStringNotContainsString("script-src 'unsafe-inline'", $csp);
    }

    public function test_api_requires_json_objects_for_order_submission(): void
    {
        $this->call('POST', '/api/orders', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{broken')
            ->assertStatus(400)->assertJsonPath('message', 'JSON invalide.');
        $this->call('POST', '/api/orders', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '[]')
            ->assertStatus(400)->assertJsonPath('message', 'Un objet JSON est requis.');
        $this->post('/api/orders', ['legalAccepted' => true], ['Accept' => 'application/json'])->assertStatus(415);
    }
}
