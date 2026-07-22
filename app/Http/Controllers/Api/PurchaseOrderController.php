<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReceivePurchaseOrderRequest;
use App\Http\Requests\StorePurchaseOrderRequest;
use App\Http\Resources\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use App\Services\PurchaseOrderService;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseOrderService $purchaseOrders) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', PurchaseOrder::class);

        $query = PurchaseOrder::query()->with(['warehouse:id,name', 'supplier:id,name', 'creator:id,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }

        return PurchaseOrderResource::collection($query->latest()->paginate(25));
    }

    public function store(StorePurchaseOrderRequest $request)
    {
        $warehouse = Warehouse::findOrFail($request->integer('warehouse_id'));

        $po = $this->purchaseOrders->create(
            warehouse: $warehouse,
            supplierId: $request->integer('supplier_id'),
            actor: $request->user(),
            items: $request->input('items'),
            notes: $request->input('notes'),
        );

        return PurchaseOrderResource::make($po->load(['warehouse', 'supplier', 'creator', 'items.product']))
            ->response()->setStatusCode(201);
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $this->authorize('view', $purchaseOrder);

        return PurchaseOrderResource::make(
            $purchaseOrder->load(['warehouse', 'supplier', 'creator', 'approver', 'items.product'])
        );
    }

    public function submit(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorize('submit', $purchaseOrder);

        $po = $this->purchaseOrders->submit($purchaseOrder, $request->user());

        return PurchaseOrderResource::make($po->load(['warehouse', 'supplier', 'items.product']));
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorize('approve', $purchaseOrder);

        $po = $this->purchaseOrders->approve($purchaseOrder, $request->user());

        return PurchaseOrderResource::make($po->load(['warehouse', 'supplier', 'approver', 'items.product']));
    }

    public function receive(ReceivePurchaseOrderRequest $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorize('receive', $purchaseOrder);

        // Reshape [{purchase_order_item_id, quantity}] into [item_id => quantity]
        // for the service, which supports partial receipt across multiple calls.
        $quantities = collect($request->input('items'))
            ->pluck('quantity', 'purchase_order_item_id')
            ->all();

        $po = $this->purchaseOrders->receive($purchaseOrder, $quantities, $request->user());

        return PurchaseOrderResource::make($po->load(['warehouse', 'supplier', 'items.product']));
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorize('cancel', $purchaseOrder);

        $po = $this->purchaseOrders->cancel($purchaseOrder, $request->user());

        return PurchaseOrderResource::make($po);
    }
}
