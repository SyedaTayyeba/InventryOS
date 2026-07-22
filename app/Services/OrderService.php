<?php

namespace App\Services;

use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Owns the sales-order lifecycle: pending -> processing -> completed, or
 * cancelled from pending/processing.
 *
 * Stock is untouched while an order is "pending" — that's a quote/cart state,
 * nothing has been promised against physical stock yet. Moving to
 * "processing" is the one transition that deducts inventory (via
 * StockMovementService, so it gets the same negative-stock guard and audit
 * ledger as every other stock change). Cancelling a "processing" order
 * reverses that deduction with a `return` movement, since the stock was
 * already taken out of the warehouse count. "completed" is terminal — once
 * an order has shipped, cancelling it is a separate returns/refund workflow,
 * not implemented here.
 */
class OrderService
{
    private const ALLOWED_TRANSITIONS = [
        Order::STATUS_PENDING => [Order::STATUS_PROCESSING, Order::STATUS_CANCELLED],
        Order::STATUS_PROCESSING => [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED],
        Order::STATUS_COMPLETED => [],
        Order::STATUS_CANCELLED => [],
    ];

    public function __construct(private StockMovementService $stockMovements) {}

    public function generateOrderNumber(): string
    {
        return 'SO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
    }

    public function create(Warehouse $warehouse, User $actor, array $items, array $customer, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($warehouse, $actor, $items, $customer, $notes) {
            $order = Order::create([
                'company_id' => $warehouse->company_id,
                'warehouse_id' => $warehouse->id,
                'order_number' => $this->generateOrderNumber(),
                'status' => Order::STATUS_PENDING,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'] ?? null,
                'customer_phone' => $customer['phone'] ?? null,
                'created_by' => $actor->id,
                'notes' => $notes,
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);
            }

            $order->load('items');
            $order->recalculateTotal();

            return $order->fresh('items');
        });
    }

    /**
     * pending -> processing: deducts stock for every line item. If any single
     * item doesn't have enough stock, the whole transaction rolls back — an
     * order is either fully reserved against real stock or not processed at all.
     */
    public function process(Order $order, User $actor): Order
    {
        $this->assertTransitionAllowed($order, Order::STATUS_PROCESSING);

        return DB::transaction(function () use ($order, $actor) {
            $order->load(['items', 'warehouse']);

            foreach ($order->items as $item) {
                $this->stockMovements->deductForSale(
                    warehouse: $order->warehouse,
                    product: $item->product,
                    quantity: $item->quantity,
                    actor: $actor,
                    order: $order,
                    productVariantId: $item->product_variant_id,
                );
            }

            $order->update(['status' => Order::STATUS_PROCESSING, 'processed_at' => now()]);

            return $order->fresh();
        });
    }

    public function complete(Order $order, User $actor): Order
    {
        $this->assertTransitionAllowed($order, Order::STATUS_COMPLETED);

        $order->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => now()]);

        return $order->fresh();
    }

    /**
     * Cancel from pending (no stock impact) or processing (restock everything
     * that was deducted, via a `return` movement referencing this order).
     */
    public function cancel(Order $order, User $actor, ?string $reason = null): Order
    {
        $this->assertTransitionAllowed($order, Order::STATUS_CANCELLED);

        return DB::transaction(function () use ($order, $actor, $reason) {
            if ($order->status === Order::STATUS_PROCESSING) {
                $order->load(['items', 'warehouse']);

                foreach ($order->items as $item) {
                    $this->stockMovements->applyMovement(
                        warehouse: $order->warehouse,
                        product: $item->product,
                        quantityChange: $item->quantity,
                        type: StockMovement::TYPE_RETURN,
                        actor: $actor,
                        productVariantId: $item->product_variant_id,
                        reference: $order,
                        reason: $reason ?? 'Order cancelled after stock was deducted',
                    );
                }
            }

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return $order->fresh();
        });
    }

    private function assertTransitionAllowed(Order $order, string $newStatus): void
    {
        $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];

        if (!in_array($newStatus, $allowed, true)) {
            throw new InvalidOrderTransitionException(
                "Cannot move order from '{$order->status}' to '{$newStatus}'."
            );
        }
    }
}
