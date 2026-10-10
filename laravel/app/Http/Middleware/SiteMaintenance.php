<?php

namespace App\Http\Middleware;

use App\Services\SiteMaintenance as MaintenanceState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SiteMaintenance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin.php', 'api/admin/*') || ! app(MaintenanceState::class)->enabled()) {
            return $next($request);
        }

        $headers = ['Retry-After' => '300', 'Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow'];
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'La boutique est temporairement en maintenance. Merci de réessayer dans quelques instants.',
                'maintenance' => true,
            ], 503, $headers);
        }

        return response()->view('pages.maintenance', [], 503, $headers);
    }
}
