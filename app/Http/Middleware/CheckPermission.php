<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        if (! $user || $user->status !== 'active') {
            abort(403, 'Your account is inactive or unauthorized.');
        }

        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        $requiredLevel = \App\Support\RoleModuleCatalog::requiredLevelForRequest($request);

        foreach ($permissions as $permission) {
            if ($user->canPerformAction($permission, $requiredLevel)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to access this resource.');
    }
}
