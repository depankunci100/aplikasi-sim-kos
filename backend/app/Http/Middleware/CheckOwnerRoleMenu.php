<?php

namespace App\Http\Middleware;

use App\Support\MenuCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces custom OwnerRole menu permissions for staff accounts.
 * Owners and Master Admins always bypass this check.
 */
class CheckOwnerRoleMenu
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isMasterAdmin() || $user->isOwner() || !$user->owner_role_id) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        $menuKey = MenuCatalog::resolveMenuKeyForRoute($routeName);

        if ($menuKey !== null && !$user->canAccessMenu($menuKey)) {
            abort(403, 'Akses ditolak. Role Anda tidak memiliki izin untuk mengakses menu ini.');
        }

        return $next($request);
    }
}
