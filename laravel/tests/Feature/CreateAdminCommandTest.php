<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_with_a_hashed_password(): void
    {
        $password = Str::random(24);

        $this->artisan('edigit:admin-create')
            ->expectsQuestion('Nom complet', 'Administratrice locale')
            ->expectsQuestion('Adresse e-mail', 'ADMIN@EXAMPLE.TEST')
            ->expectsQuestion('Mot de passe (10 caractères minimum)', $password)
            ->expectsQuestion('Confirmer le mot de passe', $password)
            ->assertSuccessful();

        $admin = DB::table('admin_users')->sole();

        $this->assertSame('admin@example.test', $admin->email);
        $this->assertSame('Administratrice locale', $admin->full_name);
        $this->assertTrue(Hash::check($password, $admin->password_hash));
        $this->assertNotSame($password, $admin->password_hash);
    }

    public function test_it_refuses_a_duplicate_email_before_asking_for_a_password(): void
    {
        DB::table('admin_users')->insert([
            'full_name' => 'Administratrice locale',
            'email' => 'admin@example.test',
            'password_hash' => Hash::make(Str::random(24)),
            'active' => true,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]);

        $this->artisan('edigit:admin-create')
            ->expectsQuestion('Nom complet', 'Autre personne')
            ->expectsQuestion('Adresse e-mail', 'ADMIN@EXAMPLE.TEST')
            ->assertFailed();

        $this->assertSame(1, DB::table('admin_users')->count());
    }

    public function test_it_rejects_a_short_password(): void
    {
        $password = Str::random(9);

        $this->artisan('edigit:admin-create')
            ->expectsQuestion('Nom complet', 'Administratrice locale')
            ->expectsQuestion('Adresse e-mail', 'admin@example.test')
            ->expectsQuestion('Mot de passe (10 caractères minimum)', $password)
            ->expectsQuestion('Confirmer le mot de passe', $password)
            ->assertFailed();

        $this->assertSame(0, DB::table('admin_users')->count());
    }

    public function test_it_rejects_a_password_confirmation_mismatch(): void
    {
        $this->artisan('edigit:admin-create')
            ->expectsQuestion('Nom complet', 'Administratrice locale')
            ->expectsQuestion('Adresse e-mail', 'admin@example.test')
            ->expectsQuestion('Mot de passe (10 caractères minimum)', Str::random(24))
            ->expectsQuestion('Confirmer le mot de passe', Str::random(24))
            ->assertFailed();

        $this->assertSame(0, DB::table('admin_users')->count());
    }

    public function test_it_rejects_an_invalid_email_before_asking_for_a_password(): void
    {
        $this->artisan('edigit:admin-create')
            ->expectsQuestion('Nom complet', 'Administratrice locale')
            ->expectsQuestion('Adresse e-mail', 'adresse-invalide')
            ->assertFailed();

        $this->assertSame(0, DB::table('admin_users')->count());
    }
}
