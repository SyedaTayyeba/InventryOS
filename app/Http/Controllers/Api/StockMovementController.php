<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Http\Requests\StoreStockTransferRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockMovementService;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function __construct(private StockMovementService $stockMovements) {}

    /** GET /api/stock-movements?warehouse_id=&product_id=&type= */
    public function index(Request $request)
    {
        $query = StockMovement::query()
            ->with(['product:id,name,sku', 'warehouse:id,name,code', 'creator:id,name'])
            ->latest();

        if ($request->filled('warehouse_id')) {
            $warehouse = Warehouse::findOrFail($request->integer('warehouse_id'));
            $this->authorize('viewHistory', [StockMovement::class, $warehouse]);
            $query->where('warehouse_id', $warehouse->id);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        return StockMovementResource::collection($query->paginate(25));
    }

    /** POST /api/stock-movements/adjust */
    public function adjust(StoreStockAdjustmentRequest $request)
    {
        $warehouse = Warehouse::findOrFail($request->integer('warehouse_id'));
        $this->authorize('adjust', [StockMovement::class, $warehouse]);

        $product = Product::findOrFail($request->integer('product_id'));

        $movement = $this->stockMovements->adjust(
            warehouse: $warehouse,
            product: $product,
            signedQuantity: $request->integer('quantity_change'),
            actor: $request->user(),
            reason: $request->string('reason'),
            productVariantId: $request->integer('product_variant_id') ?: null,
        );

        return StockMovementResource::make($movement->load(['product', 'warehouse', 'creator']))
            ->response()
            ->setStatusCode(201);
    }

    /** POST /api/stock-movements/transfer */
    public function transfer(StoreStockTransferRequest $request)
    {
        $from = Warehouse::findOrFail($request->integer('from_warehouse_id'));
        $to = Warehouse::findOrFail($request->integer('to_warehouse_id'));
        $this->authorize('createAt', [StockMovement::class, $from]);
        $this->authorize('createAt', [StockMovement::class, $to]);

        $product = Product::findOrFail($request->integer('product_id'));

        [$out, $in] = $this->stockMovements->transfer(
            from: $from,
            to: $to,
            product: $product,
            quantity: $request->integer('quantity'),
            actor: $request->user(),
            productVariantId: $request->integer('product_variant_id') ?: null,
            reason: $request->string('reason') ?: null,
        );

        return response()->json([
            'transfer_out' => new StockMovementResource($out->load(['product', 'warehouse', 'creator'])),
            'transfer_in' => new StockMovementResource($in->load(['product', 'warehouse', 'creator'])),
        ], 201);
    }
}
