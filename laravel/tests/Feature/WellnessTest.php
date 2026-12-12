<?php

namespace Tests\Feature;

use Tests\TestCase;

class WellnessTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_public_programmes_and_contact_links(): void
    {
        $hub = $this->get('/bien-etre')->assertOk()->assertSee('Programmes Bien-être');
        foreach (config('bien-etre') as $slug => $programme) {
            $path = '/bien-etre/'.$slug;
            $hub->assertSee($path);
            $response = $this->get($path)->assertOk()->assertSee($programme['nom'])->assertSee($programme['produit']);
            $response->assertSee('https://wa.me/243991768556?text='.rawurlencode('Bonjour, je souhaite en savoir plus sur le programme '.$programme['nom'].' de '.$programme['jours'].' jours.'));
            $response->assertSee('rel="canonical"', false);
            $this->get('/sitemap.xml')->assertOk()->assertSee($path);
        }
        $this->get('/bien-etre/inconnu')->assertNotFound();
        $this->get('/annonces')->assertOk();
        $this->get('/shop-cart.php')->assertOk();
    }
}
