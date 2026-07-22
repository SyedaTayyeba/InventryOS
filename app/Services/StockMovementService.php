<?php

namespace App\Services;

use App\Events\LowStockDetected;
use App\Events\StockMovementRecorded;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

/**
 * Single entry point for every stock change in the system.
 *
 * Why this exists: inventory bugs almost always come from two places touching
 * stock_levels directly and racing each other, or from adding a new movement
 * type and forgetting to update quantity somewhere. Routing every change
 * through here means:
 *   - one row-lock strategy (SELECT ... FOR UPDATE) for every writer,
 *   - one place that refuses to let quantity go negative,
 *   - one place that writes the audit ledger entry,
 *   - one place that fires the low-stock event.
 */
class StockMovementService
{
    /**
     * Apply a signed quantity change to a warehouse/product slot.
     *
     * @param int $quantityChange Positive = stock in, negative = stock out.
     * @param string $type One of StockMovement::TYPE_* constants.
     * @param \Illuminate\Database\Eloquent\Model|null $reference PurchaseOrder, Order, etc.
     *
     * @throws InsufficientStockException if the change would make stock negative.
     */
    public function applyMovement(
        Warehouse $warehouse,
        Product $product,
        int $quantityChange,
        string $type,
        User $actor,
        ?int $productVariantId = null,
        $reference = null,
        ?string $reason = null,
        ?int $linkedWarehouseId = null,
    ): StockMovement {
        return DB::transaction(function () use (
            $warehouse, $product, $quantityChange, $type, $actor,
            $productVariantId, $reference, $reason, $linkedWarehouseId
        ) {
            // Lock the specific stock slot row so two concurrent sales/transfers
            // against the same product+warehouse can't both read the same
            // "before" quantity and both succeed when only one should.
            //
            // KNOWN LIMITATION: MySQL treats NULL as distinct-from-NULL in unique
            // indexes, so the (warehouse_id, product_id, product_variant_id) unique
            // constraint on stock_levels does NOT prevent two concurrent first-ever
            // movements for the same non-variant product from both taking the "not
            // found -> create" branch below and inserting duplicate rows. The
            // transaction + row lock closes this for every movement after the first;
            // closing it fully requires either a sentinel value (e.g. variant_id = 0)
            // instead of NULL, or a generated column with a full (non-nullable) unique
            // index. Flagging rather than silently shipping it.
            $stockLevel = StockLevel::withoutTenantScope()
                ->where('warehouse_id', $warehouse->id)
                ->where('product_id', $product->id)
                ->where('product_variant_id', $productVariantId)
                ->lockForUpdate()
                ->first();

            if (!$stockLevel) {
                $stockLevel = StockLevel::create([
                    'company_id' => $warehouse->company_id,
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $productVariantId,
                    'quantity' => 0,
                ]);
            }

            $before = $stockLevel->quantity;
            $after = $before + $quantityChange;

            if ($after < 0) {
                throw new InsufficientStockException(
                    "Stock movement would drop '{$product->name}' at warehouse '{$warehouse->name}' "
                    . "below zero (current: {$before}, requested change: {$quantityChange})."
                );
            }

            $stockLevel->update(['quantity' => $after]);

            $movement = StockMovement::create([
                'company_id' => $warehouse->company_id,
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'product_variant_id' => $productVariantId,
                'type' => $type,
                'quantity_change' => $quantityChange,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->id,
                'linked_warehouse_id' => $linkedWarehouseId,
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);

            event(new StockMovementRecorded($movement));

            if ($after <= $product->low_stock_threshold) {
                event(new LowStockDetected($product, $warehouse, $after));
            }

            return $movement;
        });
    }

    /** Warehouse A -> Warehouse B: two linked movements in one transaction, or neither. */
    public function transfer(
        Warehouse $from,
        Warehouse $to,
        Product $product,
        int $quantity,
        User $actor,
        ?int $productVariantId = null,
        ?string $reason = null,
    ): array {
        return DB::transaction(function () use ($from, $to, $product, $quantity, $actor, $productVariantId, $reason) {
            $out = $this->applyMovement(
                warehouse: $from,
                product: $product,
                quantityChange: -$quantity,
                type: StockMovement::TYPE_TRANSFER_OUT,
                actor: $actor,
                productVariantId: $productVariantId,
                reason: $reason,
                linkedWarehouseId: $to->id,
            );

            $in = $this->applyMovement(
                warehouse: $to,
                product: $product,
                quantityChange: $quantity,
                type: StockMovement::TYPE_TRANSFER_IN,
                actor: $actor,
                productVariantId: $productVariantId,
                reason: $reason,
                linkedWarehouseId: $from->id,
            );

            return [$out, $in];
        });
    }

    public function receivePurchase(Warehouse $warehouse, Product $product, int $quantity, User $actor, $purchaseOrder, ?int $productVariantId = null): StockMovement
    {
        return $this->applyMovement(
            warehouse: $warehouse,
            product: $product,
            quantityChange: abs($quantity),
            type: StockMovement::TYPE_PURCHASE_RECEIVED,
            actor: $actor,
            productVariantId: $productVariantId,
            reference: $purchaseOrder,
        );
    }

    public function deductForSale(Warehouse $warehouse, Product $product, int $quantity, User $actor, $order, ?int $productVariantId = null): StockMovement
    {
        return $this->applyMovement(
            warehouse: $warehouse,
            product: $product,
            quantityChange: -abs($quantity),
            type: StockMovement::TYPE_SALE_DEDUCTION,
            actor: $actor,
            productVariantId: $productVariantId,
            reference: $order,
        );
    }

    public function adjust(Warehouse $warehouse, Product $product, int $signedQuantity, User $actor, string $reason, ?int $productVariantId = null): StockMovement
    {
        return $this->applyMovement(
            warehouse: $warehouse,
            product: $product,
            quantityChange: $signedQuantity,
            type: StockMovement::TYPE_ADJUSTMENT,
            actor: $actor,
            productVariantId: $productVariantId,
            reason: $reason,
        );
    }
}
