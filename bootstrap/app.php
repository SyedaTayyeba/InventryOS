<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Bearer-token API auth (Sanctum) is stateless by default for this app —
        // the frontend sends `Authorization: Bearer <token>`, not cookies. If a
        // same-origin SPA deployment is added later, uncomment the stateful
        // middleware below and add the frontend's domain to SANCTUM_STATEFUL_DOMAINS.
        //
        // $middleware->statefulApi();

        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        $middleware->alias([
            'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'subscription.limit' => \App\Http\Middleware\EnforceSubscriptionLimit::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Custom domain exceptions (InsufficientStockException, InvalidPurchaseOrderTransitionException,
        // InvalidOrderTransitionException) each define their own render(Request) method,
        // which Laravel calls automatically — no explicit registration needed here.

        $exceptions->shouldRenderJsonWhen(function ($request, $throwable) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
