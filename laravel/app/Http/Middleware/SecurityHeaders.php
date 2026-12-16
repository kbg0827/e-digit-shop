<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(24));
        $request->attributes->set('csp_nonce', $nonce);

        $bodyLimit = $request->is('api/analytics/pageview') ? 256 : 1048576;
        $trailingSlashPath = parse_url($request->getRequestUri(), PHP_URL_PATH) ?: $request->getPathInfo();
        $isCanonicalPage = preg_match('#^/(?:produit/[a-z0-9-]+|categorie/[a-z0-9-]+|programme-bien-etre(?:/[a-z0-9-]+)?|boutique|contact|a-propos|formations|consultations|consultation|livres-ebooks|livraison-retours|mentions-legales|confidentialite|conditions-vente|conditions-utilisation|cookies)/$#D', $trailingSlashPath) === 1;
        if ($request->isMethod('GET') && $isCanonicalPage) {
            $destination = rtrim($trailingSlashPath, '/');
            if ($request->getQueryString() !== null) {
                $destination .= '?'.$request->getQueryString();
            }
            $response = redirect($destination, 301);
        } else {
            $response = $request->is('api/*') && strlen($request->getContent()) > $bodyLimit
                ? response()->json(['message' => 'Requête trop volumineuse.'], 413)
                : $next($request);
        }
        $response->headers->set('Content-Security-Policy', "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self' 'nonce-{$nonce}' https://connect.facebook.net; script-src-attr 'none'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' data: https:; connect-src 'self' https://www.facebook.com https://connect.facebook.net; manifest-src 'self'; worker-src 'self'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        if (! app()->environment('production')) {
            $response->headers->set('X-Robots-Tag', 'noindex, follow');
        } elseif ($request->is('api/*', 'account.php', 'admin.php', 'shop-cart.php', 'checkout.php', 'login.php', 'register.php') || $response->getStatusCode() >= 400) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($request->is('api/*') || $request->is('account.php', 'admin.php', 'shop-cart.php', 'checkout.php', 'login.php', 'register.php')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
