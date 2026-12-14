<?php

namespace App\Http\Middleware;

use App\Support\OpaqueId;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decodes HMAC-authenticated OpaqueId tokens in web route parameters back
 * into integer IDs before Route Model Binding (SubstituteBindings) runs.
 *
 * Raw sequential integers (e.g. /rooms/1, /dashboard/bookings/2) or tampered
 * tokens are rejected immediately with 404 Not Found to prevent ID enumeration.
 */
class DecodeOpaqueRouteIds
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        if ($route) {
            foreach (OpaqueId::ROUTE_PARAM_NAMES as $paramName) {
                if (!$route->hasParameter($paramName)) {
                    continue;
                }

                $rawValue = $route->parameter($paramName);

                // Skip if already resolved to an object or empty
                if (!is_string($rawValue) && !is_int($rawValue)) {
                    continue;
                }

                $token = (string) $rawValue;
                $decoded = OpaqueId::decode($token);

                if ($decoded === null) {
                    abort(404);
                }

                $route->setParameter($paramName, (string) $decoded);
            }
        }

        return $next($request);
    }
}
