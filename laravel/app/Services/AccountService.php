<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class AccountService
{
    public function customer(Request $request): ?object
    {
        $expires = $request->session()->get('customer_expires_at');
        if ($expires !== null && (int) $expires <= time()) {
            $request->session()->forget(['customer_id', 'customer_expires_at']);

            return null;
        }
        $id = $request->session()->get('customer_id');

        return $id ? DB::table('customers')->where('id', $id)->first() : null;
    }

    public function requireCustomer(Request $request): object
    {
        return $this->customer($request) ?? ApiSupport::fail(401, 'Session requise.');
    }

    public function requireAdmin(Request $request): void
    {
        $expires = $request->session()->get('admin_expires_at');
        if ($expires !== null && (int) $expires <= time()) {
            $request->session()->forget(['admin_user_id', 'admin_passcode_authorized', 'admin_expires_at']);
            ApiSupport::fail(401, 'Session expirée.');
        }
        $adminId = $request->session()->get('admin_user_id');
        if ($adminId && DB::table('admin_users')->where('id', $adminId)->where('active', 1)->exists()) {
            return;
        }
        if ($request->session()->get('admin_passcode_authorized') === true) {
            return;
        }
        ApiSupport::fail(401, 'Session requise.');
    }

    public function customerPayload(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'firstName' => $row->first_name ?? '',
            'lastName' => $row->last_name ?? '',
            'email' => $row->email,
            'phone' => $row->phone ?? '',
            'address1' => $row->address1 ?? '',
            'address2' => $row->address2 ?? '',
            'city' => $row->city ?? '',
            'country' => $row->country ?? '',
        ];
    }

    public function register(Request $request, NotificationService $notifications): array
    {
        ApiSupport::throttle($request, 'auth-register', (int) env('RATE_LIMIT_AUTH_MAX', 20));
        $input = ApiSupport::jsonInput($request);
        ApiSupport::legal($input);
        $fields = $this->customerFields($input, true);
        $email = ApiSupport::email(ApiSupport::text($input, 'email'), true);
        $password = ApiSupport::password(ApiSupport::rawText($input, 'password'), true);
        if (DB::table('customers')->where('email', $email)->exists()) {
            ApiSupport::fail(409, 'Un compte existe déjà avec cet email.');
        }

        $customer = DB::transaction(function () use ($fields, $email, $password, $notifications): object {
            $timestamp = ApiSupport::isoNow();
            $id = DB::table('customers')->insertGetId([
                'first_name' => $fields['first_name'], 'last_name' => $fields['last_name'],
                'email' => $email, 'phone' => $fields['phone'], 'address1' => $fields['address1'],
                'address2' => $fields['address2'], 'city' => $fields['city'], 'country' => $fields['country'],
                'password_hash' => Hash::make($password), 'created_at' => $timestamp, 'updated_at' => $timestamp,
            ]);
            $this->activity($id, 'register', 'Création du compte client');
            $customer = DB::table('customers')->where('id', $id)->first();
            $notifications->enqueue('register', $this->customerPayload($customer) + ['createdAt' => $timestamp]);

            return $customer;
        });
        $request->session()->regenerate();
        $request->session()->put('customer_id', (int) $customer->id);
        $request->session()->put('customer_expires_at', time() + max(1, (int) env('SESSION_DAYS', 30)) * 86400);

        return $this->customerPayload($customer);
    }

    public function login(Request $request): array
    {
        ApiSupport::throttle($request, 'auth-login', (int) env('RATE_LIMIT_AUTH_MAX', 20));
        $input = ApiSupport::jsonInput($request);
        $email = ApiSupport::email(ApiSupport::text($input, 'email'), true);
        $password = ApiSupport::password(ApiSupport::rawText($input, 'password'));
        $customer = DB::table('customers')->where('email', $email)->first();
        if (! $customer || ! $this->verifyPassword($password, $customer->password_hash)) {
            ApiSupport::fail(401, 'Identifiants invalides.');
        }
        $request->session()->regenerate();
        $request->session()->put('customer_id', (int) $customer->id);
        $request->session()->put('customer_expires_at', time() + max(1, (int) env('SESSION_DAYS', 30)) * 86400);
        $this->activity((int) $customer->id, 'login', 'Connexion au compte');

        return $this->customerPayload($customer);
    }

    public function logout(Request $request): void
    {
        $customer = $this->customer($request);
        if ($customer) {
            $this->activity((int) $customer->id, 'logout', 'Déconnexion du compte');
        }
        $request->session()->forget(['customer_id', 'customer_expires_at']);
        $request->session()->regenerate();
    }

    public function update(Request $request): array
    {
        $customer = $this->requireCustomer($request);
        $fields = $this->customerFields(ApiSupport::jsonInput($request), true);
        DB::transaction(function () use ($customer, $fields): void {
            DB::table('customers')->where('id', $customer->id)->update($fields + ['updated_at' => ApiSupport::isoNow()]);
            $this->activity((int) $customer->id, 'profile_update', 'Mise à jour du profil client');
        });

        return $this->customerPayload(DB::table('customers')->where('id', $customer->id)->first());
    }

    public function adminStatus(): array
    {
        $hasAdminUsers = DB::table('admin_users')->exists();

        return ['hasAdminUsers' => $hasAdminUsers, 'setupRequired' => ! $hasAdminUsers];
    }

    public function registerAdmin(Request $request): array
    {
        ApiSupport::throttle($request, 'admin-register', (int) env('RATE_LIMIT_ADMIN_MAX', 30));
        $input = ApiSupport::jsonInput($request);
        $hasAdmin = DB::table('admin_users')->exists();
        if ($hasAdmin) {
            $this->requireAdmin($request);
        } elseif (! $this->verifySetupCode(ApiSupport::rawText($input, 'setupCode'))) {
            ApiSupport::fail(401, 'Code de création administrateur incorrect.');
        }
        $email = ApiSupport::email(ApiSupport::text($input, 'email'), true);
        $password = ApiSupport::password(ApiSupport::rawText($input, 'password'), true);
        $name = ApiSupport::limited(ApiSupport::text($input, 'fullName'), 255, 'Le nom administrateur');
        if (DB::table('admin_users')->where('email', $email)->exists()) {
            ApiSupport::fail(409, 'Un administrateur existe déjà avec cet email.');
        }
        $timestamp = ApiSupport::isoNow();
        $id = DB::table('admin_users')->insertGetId([
            'full_name' => $name, 'email' => $email, 'password_hash' => Hash::make($password),
            'active' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp,
        ]);
        if (! $hasAdmin) {
            $request->session()->regenerate();
            $request->session()->put('admin_user_id', $id);
            $request->session()->put('admin_expires_at', time() + max(1, (int) env('ADMIN_SESSION_HOURS', 8)) * 3600);
        }

        return ['id' => $id, 'fullName' => $name, 'email' => $email];
    }

    public function adminLogin(Request $request): void
    {
        ApiSupport::throttle($request, 'admin-login', (int) env('RATE_LIMIT_ADMIN_MAX', 30));
        $input = ApiSupport::jsonInput($request);
        $email = ApiSupport::text($input, 'email');
        $password = ApiSupport::rawText($input, 'password');
        if ($email !== '' || $password !== '') {
            $email = ApiSupport::email($email, true);
            $password = ApiSupport::password($password);
            $admin = DB::table('admin_users')->where('email', $email)->where('active', 1)->first();
            if (! $admin || ! $this->verifyPassword($password, $admin->password_hash)) {
                ApiSupport::fail(401, 'Identifiants administrateur invalides.');
            }
            $timestamp = ApiSupport::isoNow();
            DB::table('admin_users')->where('id', $admin->id)->update(['last_login_at' => $timestamp, 'updated_at' => $timestamp]);
            $request->session()->regenerate();
            $request->session()->forget('admin_passcode_authorized');
            $request->session()->put('admin_user_id', (int) $admin->id);
            $request->session()->put('admin_expires_at', time() + max(1, (int) env('ADMIN_SESSION_HOURS', 8)) * 3600);

            return;
        }
        if (! $this->verifySetupCode(ApiSupport::rawText($input, 'passcode'))) {
            ApiSupport::fail(401, 'Code admin incorrect.');
        }
        $request->session()->regenerate();
        $request->session()->forget('admin_user_id');
        $request->session()->put('admin_passcode_authorized', true);
        $request->session()->put('admin_expires_at', time() + max(1, (int) env('ADMIN_SESSION_HOURS', 8)) * 3600);
    }

    public function adminLogout(Request $request): void
    {
        $request->session()->forget(['admin_user_id', 'admin_passcode_authorized', 'admin_expires_at']);
        $request->session()->regenerate();
    }

    public function activity(int $customerId, string $action, string $details = ''): void
    {
        DB::table('customer_activity')->insert([
            'customer_id' => $customerId, 'action' => $action,
            'details' => trim($details), 'created_at' => ApiSupport::isoNow(),
        ]);
    }

    public function activities(int $customerId): array
    {
        return DB::table('customer_activity')->where('customer_id', $customerId)->orderByDesc('id')->limit(30)->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id, 'action' => $row->action,
                'details' => $row->details ?? '', 'createdAt' => $row->created_at,
            ])->all();
    }

    public function favorites(int $customerId, CatalogService $catalog): array
    {
        $ids = DB::table('customer_favorites')->where('customer_id', $customerId)->orderByDesc('created_at')->pluck('product_id')->all();
        $byId = collect($catalog->products())->keyBy('id');
        $favorites = [];
        foreach ($ids as $id) {
            if ($byId->has($id)) {
                $favorites[] = $byId->get($id);
            }
        }

        return ['favoriteIds' => $ids, 'favorites' => $favorites];
    }

    public function addFavorite(int $customerId, string $productId, CatalogService $catalog): array
    {
        $productId = ApiSupport::limited(trim($productId), 180, 'Le produit');
        $product = DB::table('products')->where('id', $productId)->where('active', 1)->first();
        if (! $product) {
            ApiSupport::fail(404, 'Produit introuvable.');
        }
        DB::transaction(function () use ($customerId, $productId, $product): void {
            $inserted = DB::table('customer_favorites')->insertOrIgnore([
                'customer_id' => $customerId, 'product_id' => $productId,
                'created_at' => ApiSupport::isoNow(),
            ]);
            if ($inserted) {
                $this->activity($customerId, 'favorite_added', 'Favori ajoute : '.$product->name);
            }
        });

        return $this->favorites($customerId, $catalog);
    }

    public function removeFavorite(int $customerId, string $productId, CatalogService $catalog): array
    {
        $productId = ApiSupport::limited(trim($productId), 180, 'Le produit');
        DB::transaction(function () use ($customerId, $productId): void {
            $removed = DB::table('customer_favorites')->where('customer_id', $customerId)->where('product_id', $productId)->delete();
            if ($removed) {
                $this->activity($customerId, 'favorite_removed', 'Favori retire : '.$productId);
            }
        });

        return $this->favorites($customerId, $catalog);
    }

    private function customerFields(array $input, bool $requireName): array
    {
        $limits = ['firstName' => 120, 'lastName' => 120, 'address1' => 255, 'address2' => 255, 'city' => 120, 'country' => 120];
        $fields = [];
        foreach ($limits as $name => $limit) {
            $fields[Str::snake($name)] = ApiSupport::limited(ApiSupport::text($input, $name), $limit, 'Le champ '.$name);
        }
        if ($requireName && $fields['first_name'] === '') {
            ApiSupport::fail(400, 'Le nom est obligatoire.');
        }
        $fields['phone'] = ApiSupport::phone(ApiSupport::text($input, 'phone'));

        return $fields;
    }

    private function verifyPassword(string $password, string $stored): bool
    {
        if (str_starts_with($stored, 'pbkdf2_sha256$')) {
            $parts = explode('$', $stored, 4);
            if (count($parts) !== 4 || ! ctype_digit($parts[1]) || (int) $parts[1] < 1 || (int) $parts[1] > 1000000 || ! ctype_xdigit($parts[2]) || strlen($parts[2]) % 2 !== 0 || strlen($parts[2]) > 256 || ! preg_match('/^[a-f0-9]{64}$/iD', $parts[3])) {
                return false;
            }

            return hash_equals($parts[3], hash_pbkdf2('sha256', $password, hex2bin($parts[2]), (int) $parts[1], 64, false));
        }

        return password_verify($password, $stored);
    }

    private function verifySetupCode(string $passcode): bool
    {
        $expiresAt = (int) config('services.edigit.admin_setup_expires_at', env('ADMIN_SETUP_EXPIRES_AT', 0));
        if ($expiresAt > 0 && (time() >= $expiresAt || DB::table('admin_users')->exists())) {
            return false;
        }
        if ($passcode === '' || strlen($passcode) > 256) {
            return false;
        }
        $hash = trim((string) config('services.edigit.admin_passcode_hash', env('ADMIN_PASSCODE_HASH', '')));
        if ($hash !== '') {
            return preg_match('/^[a-f0-9]{64}$/iD', $hash)
                ? hash_equals(strtolower($hash), hash('sha256', $passcode))
                : password_verify($passcode, $hash);
        }

        return ! app()->environment('production') && (string) env('ADMIN_PASSCODE', '') !== '' && hash_equals((string) env('ADMIN_PASSCODE'), $passcode);
    }
}
