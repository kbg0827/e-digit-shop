<?php

declare(strict_types=1);

// Public responses never expose notices or exception details, even when a
// deployment has an invalid production configuration.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../var/api-error.log');

require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/accounts.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/favorites.php';
require_once __DIR__ . '/submissions.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/analytics.php';
require_once __DIR__ . '/indexnow.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('Cross-Origin-Opener-Policy: same-origin');
header_remove('X-Powered-By');
if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
    header('Strict-Transport-Security: max-age=31536000');
}

$path = request_api_path();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$parts = array_values(array_filter(array_map(
    'rawurldecode',
    explode('/', trim($path, '/'))
), static fn(string $part): bool => $part !== ''));

try {
    enforce_same_origin($method);
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) fail(413, 'Requête trop volumineuse.');
    if ($path === '/api/analytics/pageview') {
        if ($method !== 'POST') fail(405, 'Méthode non autorisée.');
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 256) fail(413, 'Requête trop volumineuse.');
        enforce_rate_limit('analytics', 120);
        $input = json_input(false, 256);
        if (!is_string($input['page'] ?? null) || count($input) !== 1) fail(400, 'Page invalide.');
        analytics_record_pageview($input['page']);
        api_response(200, ['ok' => true]);
    }
    $pdo = db();

    if ($method === 'GET' && $path === '/api/health') {
        $health = [
            'ok' => true,
            'databaseReady' => true,
            'time' => now_iso(),
            'environment' => app_config()['is_prod'] ? 'production' : 'development',
        ];
        if (!app_config()['is_prod']) {
            $health['database'] = app_config()['db']['name'];
            $health['runtime'] = PHP_VERSION;
        }
        api_response(200, $health);
    }

    if ($method === 'GET' && $path === '/api/catalog') {
        api_response(200, catalog_payload($pdo));
    }

    if ($method === 'POST' && $path === '/api/assistant/product-question') {
        enforce_rate_limit('product-assistant', max(1, min(60, (int) app_config()['rate_limit_ai_max'])));
        api_response(200, ask_product_assistant($pdo, json_input(false, 2048)));
    }

    if ($method === 'GET' && $path === '/api/testimonials') {
        api_response(200, ['testimonials' => public_testimonials($pdo)]);
    }

    if ($method === 'POST' && $path === '/api/testimonials') {
        $testimonial = transaction($pdo, static fn(): array => submit_testimonial($pdo, json_input()));
        api_response(201, ['testimonial' => $testimonial]);
    }

    if ($method === 'POST' && $path === '/api/orders') {
        api_response(201, ['order' => create_order($pdo, json_input())]);
    }

    if ($method === 'POST' && $path === '/api/formation/inscription') {
        $inscription = transaction($pdo, static fn(): array => submit_formation($pdo, json_input()));
        api_response(201, ['inscription' => $inscription]);
    }

    if ($method === 'POST' && $path === '/api/consultation/demande') {
        $consultation = transaction($pdo, static fn(): array => submit_consultation($pdo, json_input()));
        api_response(201, ['consultation' => $consultation]);
    }

    if ($method === 'POST' && $path === '/api/auth/register') {
        $result = register_customer($pdo, json_input());
        api_response(
            201,
            ['customer' => $result['customer']],
            [set_cookie_header(app_config()['customer_cookie'], $result['token'])]
        );
    }

    if ($method === 'POST' && $path === '/api/auth/login') {
        $result = login_customer($pdo, json_input());
        api_response(
            200,
            ['customer' => $result['customer']],
            [set_cookie_header(app_config()['customer_cookie'], $result['token'])]
        );
    }

    if ($method === 'POST' && $path === '/api/auth/logout') {
        logout_customer($pdo);
        api_response(
            200,
            ['ok' => true],
            [delete_cookie_header(app_config()['customer_cookie'])]
        );
    }

    if ($path === '/api/account') {
        $customer = require_customer($pdo);
        if ($method === 'GET') {
            api_response(200, [
                'customer' => customer_payload($customer),
                'orders' => customer_orders($pdo, (int) $customer['id']),
                'favorites' => customer_favorites($pdo, (int) $customer['id']),
                'favoriteIds' => customer_favorite_ids($pdo, (int) $customer['id']),
                'activities' => customer_activities($pdo, (int) $customer['id']),
            ]);
        }
        if ($method === 'PUT') {
            api_response(200, ['customer' => update_customer($pdo, $customer, json_input())]);
        }
        fail(405, 'Méthode non autorisée.');
    }

    if (($parts[0] ?? '') === 'api' && ($parts[1] ?? '') === 'favorites') {
        $customer = require_customer($pdo);
        $customerId = (int) $customer['id'];

        if ($method === 'GET' && count($parts) === 2) {
            api_response(200, [
                'favorites' => customer_favorites($pdo, $customerId),
                'favoriteIds' => customer_favorite_ids($pdo, $customerId),
            ]);
        }

        if ($method === 'POST' && count($parts) === 2) {
            $data = json_input();
            $result = transaction(
                $pdo,
                static fn(): array => add_customer_favorite(
                    $pdo,
                    $customerId,
                    input_text($data, 'productId')
                )
            );
            api_response(200, $result);
        }

        if ($method === 'DELETE' && count($parts) === 3) {
            $result = transaction(
                $pdo,
                static fn(): array => remove_customer_favorite($pdo, $customerId, (string) $parts[2])
            );
            api_response(200, $result);
        }

        fail(405, 'Méthode favoris non autorisée.');
    }

    if ($method === 'GET' && $path === '/api/admin/status') {
        $hasAdminUsers = admin_user_count($pdo) > 0;
        api_response(200, [
            'hasAdminUsers' => $hasAdminUsers,
            'setupRequired' => !$hasAdminUsers,
        ]);
    }

    if ($method === 'POST' && $path === '/api/admin/register') {
        $result = create_admin_user($pdo, json_input());
        $cookies = [];
        if (!empty($result['token'])) {
            $cookies[] = set_cookie_header(app_config()['admin_cookie'], (string) $result['token'], null, 'Strict');
        }
        api_response(201, ['admin' => $result['admin']], $cookies);
    }

    if ($method === 'POST' && $path === '/api/admin/login') {
        $token = admin_authenticate($pdo, json_input());
        api_response(
            200,
            ['ok' => true],
            [set_cookie_header(app_config()['admin_cookie'], $token, null, 'Strict')]
        );
    }

    if ($method === 'POST' && $path === '/api/admin/logout') {
        admin_logout($pdo);
        api_response(
            200,
            ['ok' => true],
            [delete_cookie_header(app_config()['admin_cookie'])]
        );
    }

    if ($method === 'GET' && $path === '/api/admin/session') {
        require_session($pdo, 'admin');
        api_response(200, ['authenticated' => true]);
    }

    if (str_starts_with($path, '/api/admin/')) {
        require_session($pdo, 'admin');

        if ($method === 'GET' && $path === '/api/admin/analytics') {
            api_response(200, analytics_summary());
        }

        if ($method === 'GET' && $path === '/api/admin/catalog') {
            api_response(200, catalog_payload($pdo, true));
        }

        if ($method === 'GET' && $path === '/api/admin/orders') {
            api_response(200, [
                'orders' => admin_orders($pdo),
                'statuses' => order_status_options(),
            ]);
        }

        if (
            $method === 'PUT'
            && ($parts[2] ?? '') === 'orders'
            && ($parts[4] ?? '') === 'status'
            && count($parts) === 5
        ) {
            $order = transaction(
                $pdo,
                static fn(): array => admin_update_order_status($pdo, require_positive_id($parts[3]), json_input())
            );
            api_response(200, ['order' => $order]);
        }

        if ($method === 'GET' && $path === '/api/admin/testimonials') {
            api_response(200, ['testimonials' => admin_testimonials($pdo)]);
        }

        if (
            $method === 'PUT'
            && ($parts[2] ?? '') === 'testimonials'
            && count($parts) === 4
        ) {
            $testimonial = transaction(
                $pdo,
                static fn(): array => admin_update_testimonial($pdo, require_positive_id($parts[3]), json_input())
            );
            api_response(200, ['testimonial' => $testimonial]);
        }

        if (
            $method === 'DELETE'
            && ($parts[2] ?? '') === 'testimonials'
            && count($parts) === 4
        ) {
            transaction($pdo, static fn() => admin_delete_testimonial($pdo, require_positive_id($parts[3])));
            api_response(200, ['ok' => true]);
        }

        if ($method === 'POST' && $path === '/api/admin/import') {
            $data = json_input(true);
            $products = array_is_list($data) ? $data : ($data['products'] ?? []);
            $discounts = array_is_list($data) ? [] : ($data['discounts'] ?? []);
            if (!is_array($products) || !array_is_list($products) || count($products) > 1000 || !is_array($discounts) || !array_is_list($discounts) || count($discounts) > 1000) {
                fail(400, 'Catalogue invalide.');
            }
            foreach (array_merge($products, $discounts) as $entry) {
                if (!is_array($entry)) fail(400, 'Entrée de catalogue invalide.');
            }
            $indexnowBefore = indexnow_catalog_snapshot($pdo);
            transaction($pdo, static function () use ($pdo, $products, $discounts): void {
                $pdo->exec('DELETE FROM product_highlights');
                $pdo->exec('DELETE FROM product_prices');
                $pdo->exec('DELETE FROM products');
                foreach ($products as $index => $product) {
                    if (is_array($product)) {
                        upsert_product($pdo, $product, $index * 10);
                    }
                }
                if (is_array($discounts)) {
                    $pdo->exec('DELETE FROM discounts');
                    foreach ($discounts as $discount) {
                        if (is_array($discount)) {
                            upsert_discount($pdo, $discount);
                        }
                    }
                }
            });
            indexnow_notify_after_catalog_change($pdo, $indexnowBefore);
            api_response(200, catalog_payload($pdo, true));
        }

        if ($method === 'POST' && $path === '/api/admin/products/reset') {
            $indexnowBefore = indexnow_catalog_snapshot($pdo);
            transaction($pdo, static fn() => seed_database($pdo, true));
            indexnow_notify_after_catalog_change($pdo, $indexnowBefore);
            api_response(200, catalog_payload($pdo, true));
        }

        if (($parts[2] ?? '') === 'products') {
            if ($method === 'POST' && count($parts) === 3) {
                $indexnowBefore = indexnow_catalog_snapshot($pdo);
                $product = transaction($pdo, static fn(): array => upsert_product($pdo, json_input()));
                indexnow_notify_after_catalog_change($pdo, $indexnowBefore);
                api_response(201, ['product' => $product]);
            }
            if ($method === 'PUT' && count($parts) === 4) {
                $data = json_input();
                $data['id'] = $parts[3];
                $indexnowBefore = indexnow_catalog_snapshot($pdo);
                $product = transaction($pdo, static fn(): array => upsert_product($pdo, $data));
                indexnow_notify_after_catalog_change($pdo, $indexnowBefore);
                api_response(200, ['product' => $product]);
            }
            if ($method === 'DELETE' && count($parts) === 4) {
                $indexnowBefore = indexnow_catalog_snapshot($pdo);
                $statement = $pdo->prepare('DELETE FROM products WHERE id = ?');
                $statement->execute([$parts[3]]);
                indexnow_notify_after_catalog_change($pdo, $indexnowBefore);
                api_response(200, ['ok' => true]);
            }
        }

        if ($method === 'PUT' && ($parts[2] ?? '') === 'delivery-rates' && count($parts) === 4) {
            $input = json_input();
            $input['id'] = $parts[3];
            api_response(200, ['deliveryRate' => save_delivery_rate($pdo, $input)]);
        }

        if (($parts[2] ?? '') === 'discounts') {
            if ($method === 'POST' && count($parts) === 3) {
                $discount = transaction($pdo, static fn(): array => upsert_discount($pdo, json_input()));
                api_response(201, ['discount' => $discount]);
            }
            if ($method === 'PUT' && count($parts) === 4) {
                $data = json_input();
                $data['code'] = $parts[3];
                $discount = transaction($pdo, static fn(): array => upsert_discount($pdo, $data));
                api_response(200, ['discount' => $discount]);
            }
            if ($method === 'DELETE' && count($parts) === 4) {
                $statement = $pdo->prepare('DELETE FROM discounts WHERE code = ?');
                $statement->execute([$parts[3]]);
                api_response(200, ['ok' => true]);
            }
        }

        if ($method === 'GET' && $path === '/api/admin/formation-inscriptions') {
            $rows = $pdo->query('SELECT * FROM formation_inscriptions ORDER BY id DESC')->fetchAll();
            api_response(200, ['inscriptions' => array_map('formation_payload', $rows)]);
        }
        if (
            $method === 'DELETE'
            && ($parts[2] ?? '') === 'formation-inscriptions'
            && count($parts) === 4
        ) {
            $statement = $pdo->prepare('DELETE FROM formation_inscriptions WHERE id = ?');
            $statement->execute([require_positive_id($parts[3])]);
            api_response(200, ['ok' => true]);
        }

        if ($method === 'GET' && $path === '/api/admin/consultations') {
            $rows = $pdo->query('SELECT * FROM consultations_bzzworld ORDER BY id DESC')->fetchAll();
            api_response(200, ['consultations' => array_map('consultation_payload', $rows)]);
        }
        if (
            $method === 'DELETE'
            && ($parts[2] ?? '') === 'consultations'
            && count($parts) === 4
        ) {
            $statement = $pdo->prepare('DELETE FROM consultations_bzzworld WHERE id = ?');
            $statement->execute([require_positive_id($parts[3])]);
            api_response(200, ['ok' => true]);
        }

        fail(404, 'Route admin introuvable.');
    }

    fail(404, 'Route API introuvable.');
} catch (ApiException $exception) {
    api_response($exception->status, ['message' => $exception->getMessage()]);
} catch (PDOException $exception) {
    error_log('[database] Request failed (' . $exception->getCode() . ').');
    $status = database_error_status($exception);
    api_response($status, ['message' => $status === 503 ? 'Service temporairement indisponible. Réessayez plus tard.' : 'Erreur de base de données.']);
} catch (Throwable $exception) {
    error_log('[api] Request failed (' . get_class($exception) . ').');
    api_response(500, ['message' => 'Erreur serveur.']);
}
