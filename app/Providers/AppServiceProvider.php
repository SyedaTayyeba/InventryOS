<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // StockMovementService, PurchaseOrderService, OrderService, ReportService,
        // and PasswordResetService are all resolved via the container's default
        // autowiring (no explicit bindings needed — they take no interfaces,
        // only concrete constructor dependencies).
    }
}
