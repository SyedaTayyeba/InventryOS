<?php

namespace App\Services;

use App\Exceptions\InvalidPurchaseOrderTransitionException;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Owns the purchase-order lifecycle: draft -> pending -> approved -> received,
 * or cancelled from any non-received state. Receiving is the one transition
 * that touches inventory, and it does so exclusively through
 * StockMovementService so every unit received leaves the same audit trail as
 * every other stock change in the system.
 */
class PurchaseOrderService
{
    /** Status transitions allowed FROM each status. */
    private const ALLOWED_TRANSITIONS = [
        PurchaseOrder::STATUS_DRAFT => [PurchaseOrder::STATUS_PENDING, PurchaseOrder::STATUS_CANCELLED],
        PurchaseOrder::STATUS_PENDING => [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_CANCELLED],
        PurchaseOrder::STATUS_APPROVED => [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_CANCELLED],
        PurchaseOrder::STATUS_RECEIVED => [],
        PurchaseOrder::STATUS_CANCELLED => [],
    ];

    public function __construct(private StockMovementService $stockMovements) {}

    public function generatePoNumber(int $companyId): string
    {
        return 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
    }

    public function create(Warehouse $warehouse, int $supplierId, User $actor, array $items, ?string $notes = null): PurchaseOrder
    {
        return DB::transaction(function () use ($warehouse, $supplierId, $actor, $items, $notes) {
            $po = PurchaseOrder::create([
                'company_id' => $warehouse->company_id,
                'warehouse_id' => $warehouse->id,
                'supplier_id' => $supplierId,
                'po_number' => $this->generatePoNumber($warehouse->company_id),
                'status' => PurchaseOrder::STATUS_DRAFT,
                'created_by' => $actor->id,
                'notes' => $notes,
            ]);

            foreach ($items as $item) {
                $po->items()->create([
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['product_variant_id'] ?? null,
                    'quantity_ordered' => $item['quantity_ordered'],
                    'unit_cost' => $item['unit_cost'],
                ]);
            }

            $po->load('items');
            $po->recalculateTotal();

            return $po->fresh('items');
        });
    }

    public function transitionTo(PurchaseOrder $po, string $newStatus, User $actor): PurchaseOrder
    {
        $allowed = self::ALLOWED_TRANSITIONS[$po->status] ?? [];

        if (!in_array($newStatus, $allowed, true)) {
            throw new InvalidPurchaseOrderTransitionException(
                "Cannot move purchase order from '{$po->status}' to '{$newStatus}'."
            );
        }

        if ($newStatus === PurchaseOrder::STATUS_APPROVED) {
            $po->update(['status' => $newStatus, 'approved_by' => $actor->id]);
        } else {
            $po->update(['status' => $newStatus]);
        }

        return $po->fresh();
    }

    public function submit(PurchaseOrder $po, User $actor): PurchaseOrder
    {
        return $this->transitionTo($po, PurchaseOrder::STATUS_PENDING, $actor);
    }

    public function approve(PurchaseOrder $po, User $actor): PurchaseOrder
    {
        return $this->transitionTo($po, PurchaseOrder::STATUS_APPROVED, $actor);
    }

    public function cancel(PurchaseOrder $po, User $actor): PurchaseOrder
    {
        return $this->transitionTo($po, PurchaseOrder::STATUS_CANCELLED, $actor);
    }

    /**
     * Receive some or all of an approved PO's items into stock.
     *
     * @param array<int,int> $receivedQuantities Map of purchase_order_item_id => quantity being received now.
     *                                            Supports partial receiving across multiple calls.
     */
    public function receive(PurchaseOrder $po, array $receivedQuantities, User $actor): PurchaseOrder
    {
        if ($po->status !== PurchaseOrder::STATUS_APPROVED) {
            throw new InvalidPurchaseOrderTransitionException(
                "Purchase order must be 'approved' before it can be received (currently '{$po->status}')."
            );
        }

        return DB::transaction(function () use ($po, $receivedQuantities, $actor) {
            $po->load(['items', 'warehouse']);

            foreach ($po->items as $item) {
                $qty = $receivedQuantities[$item->id] ?? 0;

                if ($qty <= 0) {
                    continue;
                }

                if ($qty > $item->remainingToReceive()) {
                    throw new InvalidPurchaseOrderTransitionException(
                        "Cannot receive {$qty} units of item #{$item->id}; only {$item->remainingToReceive()} remain unreceived."
                    );
                }

                $this->stockMovements->receivePurchase(
                    warehouse: $po->warehouse,
                    product: $item->product,
                    quantity: $qty,
                    actor: $actor,
                    purchaseOrder: $po,
                    productVariantId: $item->product_variant_id,
                );

                $item->increment('quantity_received', $qty);
            }

            $po->load('items');
            $fullyReceived = $po->items->every(fn ($i) => $i->remainingToReceive() === 0);

            if ($fullyReceived) {
                $po->update(['status' => PurchaseOrder::STATUS_RECEIVED, 'received_at' => now()]);
            }

            return $po->fresh('items');
        });
    }
}
