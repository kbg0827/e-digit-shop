<?php

namespace Tests\Feature;

use App\Support\AgentReadiness;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_negotiation_preserves_html_and_public_headers(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->get('/', ['Accept' => 'text/markdown'])->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=utf-8')
            ->assertHeader('Vary', 'Accept')
            ->assertHeader('Link', AgentReadiness::LINK)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('# E-Digit Shop')
            ->assertDontSee('<html', false);
        foreach (['text/html', 'text/markdown;q=0,text/html', 'text/html;q=0.9,text/markdown;q=0.1'] as $accept) {
            $response = $this->get('/', ['Accept' => $accept])->assertOk()
                ->assertHeader('Vary', 'Accept')
                ->assertHeader('X-Robots-Tag', 'noindex, follow')
                ->assertSee('<html', false)
                ->assertSee('/js/webmcp-public.js')
                ->assertSee('/a-propos');
            $this->assertStringStartsWith('text/html', $response->headers->get('Content-Type'));
        }
        $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')->assertSee('/boutique');
    }

    public function test_mcp_exposes_only_public_pages_and_both_cards_agree(): void
    {
        $this->get('/mcp')->assertStatus(405);
        $primary = $this->get('/mcp/server-card')->assertOk()->json();
        $this->get('/.well-known/mcp/server-card.json')->assertOk()->assertExactJson($primary);
        $this->assertStringEndsWith('/mcp', $primary['remotes'][0]['url']);
        $rpc = static fn (string $method, array $params = []): array => ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params];
        $this->postJson('/mcp', $rpc('initialize', ['protocolVersion' => '2025-11-25']))->assertOk()->assertJsonPath('result.protocolVersion', '2025-11-25');
        $this->postJson('/mcp', $rpc('tools/list'))->assertOk()->assertJsonPath('result.tools.0.name', 'get_public_pages')->assertJsonCount(1, 'result.tools');
        $this->assertStringContainsString('/contact', $this->postJson('/mcp', $rpc('tools/call', ['name' => 'get_public_pages']))->assertOk()->json('result.content.0.text'));
        $this->postJson('/mcp', $rpc('tools/call', ['name' => 'get_private_orders']))->assertOk()->assertJsonPath('error.code', -32602);
        $this->postJson('/mcp', $rpc('tools/list'), ['Origin' => 'https://example.net'])->assertForbidden();
    }

    public function test_sitemap_only_includes_configured_valid_dates(): void
    {
        config()->set('seo.agent_lastmod', json_encode(['/' => '2026-11-01', '/boutique' => '2026-02-31', '/contact' => '2099-01-01']));
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertSame(1, substr_count($xml, '<lastmod>'));
        $this->assertStringContainsString('<lastmod>2026-11-01</lastmod>', $xml);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertDontSee('Content-Signal');
    }
}
