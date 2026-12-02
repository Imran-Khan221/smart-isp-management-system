<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->status !== 'active' || ! $user->isCustomer() || ! $user->client) {
            abort(403, 'Customer portal access is restricted to registered customer accounts.');
        }

        return $next($request);
    }
}
