<?php

namespace Tests\Feature;

use App\Services\CatalogService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_seed_populates_catalog_and_marks_it_initialized(): void
    {
        $this->assertDatabaseCount('products', 0);

        $this->seed(CatalogSeeder::class);

        $this->assertGreaterThan(0, DB::table('products')->count());
        $this->assertDatabaseHas('products', ['id' => 'angel-moon']);
        $this->assertDatabaseHas('settings', ['key' => 'catalog_initialized_at']);
    }

    public function test_repeated_seed_preserves_edits_and_deletions_even_when_catalog_is_empty(): void
    {
        $this->seed(CatalogSeeder::class);
        $initialCount = DB::table('products')->count();
        DB::table('products')->where('id', 'angel-moon')->delete();
        DB::table('products')->where('id', 'alphameta')->update(['name' => 'Nom local modifié']);

        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('products', $initialCount - 1);
        $this->assertDatabaseMissing('products', ['id' => 'angel-moon']);
        $this->assertDatabaseHas('products', ['id' => 'alphameta', 'name' => 'Nom local modifié']);

        DB::table('products')->delete();
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_existing_catalog_is_preserved_when_marker_is_added_on_upgrade(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('settings')->where('key', 'catalog_initialized_at')->delete();
        DB::table('products')->where('id', 'angel-moon')->delete();

        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseMissing('products', ['id' => 'angel-moon']);
        $this->assertDatabaseHas('settings', ['key' => 'catalog_initialized_at']);
    }

    public function test_explicit_catalog_reset_restores_deleted_seed_product(): void
    {
        $this->seed(CatalogSeeder::class);
        DB::table('products')->where('id', 'angel-moon')->delete();

        app(CatalogService::class)->reset();

        $this->assertDatabaseHas('products', ['id' => 'angel-moon']);
    }
}
