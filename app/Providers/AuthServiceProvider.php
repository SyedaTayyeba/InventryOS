<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Policies\CategoryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\UserPolicy;
use App\Policies\WarehousePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Product::class => ProductPolicy::class,
        Category::class => CategoryPolicy::class,
        Supplier::class => SupplierPolicy::class,
        PurchaseOrder::class => PurchaseOrderPolicy::class,
        Order::class => OrderPolicy::class,
        Warehouse::class => WarehousePolicy::class,
        User::class => UserPolicy::class,
        // StockMovementPolicy and ReportPolicy aren't tied to a single model
        // (warehouse-scoped / not a resource at all, respectively) — they're
        // invoked explicitly rather than auto-resolved. See
        // StockMovementController and ReportController for how.
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
