<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces the per-plan limits already modeled on Company
 * (hasReachedWarehouseLimit/ProductLimit/UserLimit) before a creating
 * request is allowed through. Registered per-route with a parameter, e.g.
 * `->middleware('subscription.limit:warehouses')`, rather than globally,
 * since it only applies to the handful of "create a new X" endpoints.
 *
 * A plan with a null limit (config'd as unlimited) never blocks.
 */
class EnforceSubscriptionLimit
{
    public function handle(Request $request, Closure $next, string $resource): Response
    {
        $user = $request->user();
        $company = $user?->company;

        if (!$company) {
            return $next($request);
        }

        $reached = match ($resource) {
            'warehouses' => $company->hasReachedWarehouseLimit(),
            'products' => $company->hasReachedProductLimit(),
            'users' => $company->hasReachedUserLimit(),
            default => false,
        };

        if ($reached) {
            return response()->json([
                'message' => "Your plan's {$resource} limit has been reached. Upgrade your subscription to add more.",
                'error' => 'subscription_limit_reached',
            ], 403);
        }

        return $next($request);
    }
}
