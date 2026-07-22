<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\WarehouseController;
use Illuminate\Support\Facades\Route;


Route::get('/test', function () {
    return response()->json(['ok' => true]);
});
/*
|--------------------------------------------------------------------------
| Public auth routes (rate-limited, no Sanctum guard)
|--------------------------------------------------------------------------
*/
Route::middleware(['throttle:10,1'])->prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});
use Illuminate\Http\Request;

Route::middleware('auth:sanctum')->get('/whoami', function (Request $request) {
    return response()->json([
        'user' => $request->user(),
    ]);
});
/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum'])->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
            ->middleware('signed')->name('verification.verify');
        Route::post('/email/resend', [EmailVerificationController::class, 'resend']);
    });

    Route::get('/warehouses', [WarehouseController::class, 'index']);
    Route::post('/warehouses', [WarehouseController::class, 'store'])->middleware('subscription.limit:warehouses');
    Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show']);
    Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'update']);
    Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy']);
    Route::put('/warehouses/{warehouse}/staff', [WarehouseController::class, 'assignStaff']);

    Route::get('/staff', [StaffController::class, 'index']);
    Route::post('/staff', [StaffController::class, 'store'])->middleware('subscription.limit:users');
    Route::put('/staff/{user}', [StaffController::class, 'update']);
    Route::delete('/staff/{user}', [StaffController::class, 'destroy']);

    Route::get('/stock-movements', [StockMovementController::class, 'index']);
    Route::post('/stock-movements/adjust', [StockMovementController::class, 'adjust']);
    Route::post('/stock-movements/transfer', [StockMovementController::class, 'transfer']);

    // Barcode lookup goes before the {product} wildcard route so "barcode" isn't
    // parsed as a product ID.
    Route::get('/products/barcode/{barcode}', [ProductController::class, 'findByBarcode']);
    Route::post('/products', [ProductController::class, 'store'])->middleware('subscription.limit:products');
    Route::apiResource('products', ProductController::class)->except(['store']);

    Route::apiResource('categories', CategoryController::class)->except(['show']);

    Route::apiResource('suppliers', SupplierController::class);

    Route::apiResource('purchase-orders', PurchaseOrderController::class)->only(['index', 'store', 'show']);
    Route::post('/purchase-orders/{purchaseOrder}/submit', [PurchaseOrderController::class, 'submit']);
    Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve']);
    Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive']);
    Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel']);

    Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show']);
    Route::post('/orders/{order}/process', [OrderController::class, 'process']);
    Route::post('/orders/{order}/complete', [OrderController::class, 'complete']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

    Route::prefix('reports')->group(function () {
        Route::get('/inventory-valuation', [ReportController::class, 'inventoryValuation']);
        Route::get('/low-stock', [ReportController::class, 'lowStock']);
        Route::get('/purchase-trends', [ReportController::class, 'purchaseTrends']);
        Route::get('/sales-summary', [ReportController::class, 'salesSummary']);
        Route::get('/warehouse-performance', [ReportController::class, 'warehousePerformance']);
    });
});
