<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WellnessProgramTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_program_pages_show_separate_program_details_and_whatsapp_links(): void
    {
        $this->get('/programme-bien-etre')
            ->assertOk()
            ->assertSee('Programme Bien-être')
            ->assertSee('/programme-bien-etre/silvienana', false)
            ->assertSee('/programme-bien-etre/alpha-vmax', false)
            ->assertSee('/programme-bien-etre/alpha-meta', false);

        $silvieNaNaPage = $this->get('/programme-bien-etre/silvienana')
            ->assertOk()
            ->assertSee('28 jours')
            ->assertSee('Les habitudes de bien-être au quotidien qui régulent notre métabolisme.')
            ->assertSee('AU RÉVEIL')
            ->assertSee('1. Méditation et gratitude')
            ->assertSee('RAPPELS QUOTIDIENS ET HEBDOMADAIRES')
            ->assertSee('LUNDI')
            ->assertSee('REPAS 13H')
            ->assertSee('Crudités + œufs durs')
            ->assertSee('Courges et citrouilles, pondu (feuilles de manioc)')
            ->assertSee('jus de Lemon.')
            ->assertSee('Diapositive 12 sur 12')
            ->assertSee('Transcription complète de l’affiche SilvieNaNa')
            ->assertSee('12 sachets Alpha Meta / Jour')
            ->assertSee('Eviter les viandes rouge')
            ->assertSee('silvienana-affiche.webp')
            ->assertSee('tabindex="-1"', false)
            ->assertSee('https://wa.me/243991768556?text=', false)
            ->assertSee('Programme%20SilvieNaNa', false)
            ->assertSee('Retour à tous les programmes')
            ->assertDontSee('Information importante')
            ->assertDontSee('professionnel de santé');

        for ($slideNumber = 1; $slideNumber <= 12; $slideNumber++) {
            $silvieNaNaPage->assertSee(sprintf('silvienana-slide-%02d.webp', $slideNumber));
        }

        $this->get('/programme-bien-etre/alpha-vmax')
            ->assertOk()
            ->assertSee('48 jours')
            ->assertSee('Première boîte')
            ->assertSee('Deuxième boîte')
            ->assertSee('Troisième boîte');

        $this->get('/programme-bien-etre/alpha-meta')
            ->assertOk()
            ->assertSee('L’étincelle de la vie')
            ->assertSee('Bénéfice annoncé 9')
            ->assertSee('ne constituent ni un avis médical ni une garantie de résultat');
    }

    public function test_silvienana_keeps_custom_content_alongside_the_original_slides(): void
    {
        $program = DB::table('wellness_programs')->where('slug', 'silvienana');
        $program->update([
            'summary' => 'Résumé personnalisé',
            'description' => 'Présentation personnalisée',
            'benefits' => json_encode(['Bénéfice personnalisé'], JSON_THROW_ON_ERROR),
            'schedule' => json_encode([['title' => 'Étape personnalisée', 'description' => 'Activité du matin']], JSON_THROW_ON_ERROR),
            'image' => 'img/programmes/silvienana.jpg',
            'gallery' => '[]',
            'updated_at' => now()->addDay(),
        ]);
        $migration = require database_path('migrations/2026_12_16_133856_update_silvienana_with_original_slides.php');
        $migration->up();
        $this->get('/programme-bien-etre/silvienana')->assertOk()
            ->assertSee('Résumé personnalisé')->assertSee('Présentation personnalisée')
            ->assertSee('Bénéfice personnalisé')->assertSee('Étape personnalisée')
            ->assertSee('silvienana-affiche.webp')->assertSee('Diapositive 12 sur 12')
            ->assertSee('silvienana-slide-12.webp')->assertDontSee('Diapositive 13 sur');
        $migration->down();
        $this->assertSame('Présentation personnalisée', $program->value('description'));
    }

    public function test_legacy_announcement_urls_redirect_and_unpublished_programs_are_hidden(): void
    {
        $this->get('/annonces')->assertStatus(301)->assertRedirect('/programme-bien-etre');
        $this->get('/annonces.php')->assertStatus(301)->assertRedirect('/programme-bien-etre');

        DB::table('wellness_programs')->where('slug', 'silvienana')->update(['published' => false]);

        $this->get('/programme-bien-etre/silvienana')->assertNotFound();
        $this->get('/programme-bien-etre')->assertOk()->assertDontSee('/programme-bien-etre/silvienana', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/programme-bien-etre/silvienana', false);
    }

    public function test_administrators_can_manage_program_content_without_changing_a_permalink(): void
    {
        $this->get('/admin.php')->assertOk()
            ->assertSee('data-admin-nav="wellness-programs"', false)
            ->assertSee('id="wellness-program-form"', false)
            ->assertSee('wellness-program-image-file', false);
        $this->getJson('/api/admin/wellness-programs')->assertUnauthorized();
        $this->signInAdmin();
        $this->getJson('/api/admin/wellness-programs')->assertOk()->assertJsonCount(3, 'programs');

        $program = [
            'name' => 'Nouveau parcours',
            'slug' => 'nouveau-parcours',
            'duration' => '14 jours',
            'summary' => 'Un parcours de test.',
            'description' => 'Présentation modifiable.',
            'objectives' => ['Découvrir le contenu.'],
            'benefits' => ['Bénéfice annoncé par le support.'],
            'schedule' => [['title' => 'Étape 1', 'description' => 'Premier temps.']],
            'recommendations' => ['Demander un avis professionnel.'],
            'supportProducts' => ['Produit de test'],
            'image' => null,
            'imageAlt' => 'Affiche du nouveau parcours.',
            'gallery' => [],
            'published' => false,
            'sortOrder' => 4,
        ];

        $created = $this->postJson('/api/admin/wellness-programs', $program)
            ->assertCreated()
            ->assertJsonPath('program.slug', 'nouveau-parcours')
            ->json('program');

        $this->putJson('/api/admin/wellness-programs/'.$created['id'], array_merge($program, [
            'slug' => 'permalien-modifie',
            'name' => 'Parcours modifié',
        ]))->assertOk()->assertJsonPath('program.slug', 'nouveau-parcours')
            ->assertJsonPath('program.name', 'Parcours modifié');

        $this->assertDatabaseHas('wellness_programs', [
            'id' => $created['id'],
            'slug' => 'nouveau-parcours',
            'name' => 'Parcours modifié',
        ]);
        $this->putJson('/api/admin/wellness-programs/'.$created['id'], array_merge($program, ['published' => true]))
            ->assertUnprocessable();
    }

    public function test_administrators_can_upload_a_local_program_image(): void
    {
        $this->signInAdmin();
        $program = $this->postJson('/api/admin/wellness-programs', [
            'name' => 'Programme avec visuel',
            'slug' => 'programme-avec-visuel',
            'duration' => '7 jours',
            'summary' => 'Résumé du programme.',
            'description' => 'Présentation du programme.',
            'objectives' => [],
            'benefits' => [],
            'schedule' => [],
            'recommendations' => [],
            'supportProducts' => [],
            'image' => null,
            'imageAlt' => 'Visuel du programme avec son produit.',
            'gallery' => [],
            'published' => false,
            'sortOrder' => 4,
        ])->assertCreated()->json('program');

        $response = $this->post('/api/admin/wellness-programs/'.$program['id'].'/image', [
            'image' => UploadedFile::fake()->createWithContent(
                'cover.jpg',
                file_get_contents(public_path('img/programmes/silvienana.jpg'))
            ),
        ]);
        $imagePath = $response->json('program.image');
        if (is_string($imagePath) && preg_match('#\Aimg/programmes/programme-avec-visuel-[a-f0-9]{16}\.(?:jpg|jpeg|png|webp)\z#', $imagePath) === 1) {
            $uploadedImage = public_path($imagePath);
            if (is_file($uploadedImage)) {
                unlink($uploadedImage);
            }
        }

        $response->assertOk();
        $this->assertIsString($imagePath);
        $this->assertStringStartsWith('img/programmes/programme-avec-visuel-', $imagePath);
        $this->assertDatabaseHas('wellness_programs', [
            'id' => $program['id'],
            'image' => $imagePath,
        ]);
    }

    private function signInAdmin(): void
    {
        DB::table('admin_users')->insert([
            'full_name' => 'Admin Test',
            'email' => 'wellness-admin@example.test',
            'password_hash' => Hash::make('wellness-test-secret'),
            'active' => true,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]);
        $this->postJson('/api/admin/login', [
            'email' => 'wellness-admin@example.test',
            'password' => 'wellness-test-secret',
        ])->assertOk();
    }
}
