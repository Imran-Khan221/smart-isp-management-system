<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->status !== 'active') {
            abort(403, 'Unauthorized account status.');
        }

        if ($user->isCustomer()) {
            abort(403, 'Customers cannot access staff administration modules.');
        }

        return $next($request);
    }
}
