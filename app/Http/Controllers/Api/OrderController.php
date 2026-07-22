<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Warehouse;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query()->with(['warehouse:id,name', 'creator:id,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }

        return OrderResource::collection($query->latest()->paginate(25));
    }

    public function store(StoreOrderRequest $request)
    {
        $warehouse = Warehouse::findOrFail($request->integer('warehouse_id'));

        $order = $this->orders->create(
            warehouse: $warehouse,
            actor: $request->user(),
            items: $request->input('items'),
            customer: $request->input('customer'),
            notes: $request->input('notes'),
        );

        return OrderResource::make($order->load(['warehouse', 'creator', 'items.product']))
            ->response()->setStatusCode(201);
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);

        return OrderResource::make($order->load(['warehouse', 'creator', 'items.product']));
    }

    public function process(Request $request, Order $order)
    {
        $this->authorize('process', $order);

        $order = $this->orders->process($order, $request->user());

        return OrderResource::make($order->load(['warehouse', 'items.product']));
    }

    public function complete(Request $request, Order $order)
    {
        $this->authorize('complete', $order);

        $order = $this->orders->complete($order, $request->user());

        return OrderResource::make($order->load(['warehouse', 'items.product']));
    }

    public function cancel(CancelOrderRequest $request, Order $order)
    {
        $this->authorize('cancel', $order);

        $order = $this->orders->cancel($order, $request->user(), $request->input('reason'));

        return OrderResource::make($order->load(['warehouse', 'items.product']));
    }
}
