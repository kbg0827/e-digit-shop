<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('edigit:admin-create')]
#[Description('Créer un administrateur par saisie interactive sécurisée.')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Cette commande demande une saisie interactive.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nom complet'));
        $email = mb_strtolower(trim((string) $this->ask('Adresse e-mail')));

        $identityValidation = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
            ],
            [
                'name.required' => 'Le nom complet est requis.',
                'name.max' => 'Le nom complet est trop long.',
                'email.required' => "L'adresse e-mail est requise.",
                'email.email' => "L'adresse e-mail est invalide.",
                'email.max' => "L'adresse e-mail est trop longue.",
            ],
        );

        if ($identityValidation->fails()) {
            $this->error($identityValidation->errors()->first());

            return self::FAILURE;
        }

        if (DB::table('admin_users')->where('email', $email)->exists()) {
            $this->error('Un administrateur utilise déjà cette adresse e-mail.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Mot de passe (10 caractères minimum)', false);
        $confirmation = (string) $this->secret('Confirmer le mot de passe', false);

        if (mb_strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Le mot de passe doit contenir au moins 10 caractères et au maximum 72 octets.');

            return self::FAILURE;
        }

        if (! hash_equals($password, $confirmation)) {
            $this->error('La confirmation du mot de passe ne correspond pas.');

            return self::FAILURE;
        }

        $passwordHash = Hash::make($password);
        unset($password, $confirmation);

        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        try {
            DB::table('admin_users')->insert([
                'full_name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->error('Un administrateur utilise déjà cette adresse e-mail.');

            return self::FAILURE;
        }

        $this->info('Le compte administrateur a été créé.');

        return self::SUCCESS;
    }
}
