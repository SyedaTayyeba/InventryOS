<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * All queries here go through Eloquent (Product::query(), StockLevel::query(),
 * etc.) rather than DB::table(), specifically so they inherit the
 * BelongsToCompany global scope automatically instead of needing company_id
 * filters hand-written and possibly forgotten in every report method.
 */
class ReportService
{
    /**
     * Total stock value (quantity * cost_price) per warehouse, plus a grand
     * total. Uses cost_price (not selling_price) because "valuation" means
     * what the inventory cost the business, not what it could sell for.
     */
    public function inventoryValuation(?int $warehouseId = null): array
    {
        $query = StockLevel::query()
            ->join('products', 'products.id', '=', 'stock_levels.product_id')
            ->join('warehouses', 'warehouses.id', '=', 'stock_levels.warehouse_id')
            ->when($warehouseId, fn ($q) => $q->where('stock_levels.warehouse_id', $warehouseId))
            ->groupBy('stock_levels.warehouse_id', 'warehouses.name')
            ->select([
                'stock_levels.warehouse_id',
                'warehouses.name as warehouse_name',
                DB::raw('SUM(stock_levels.quantity) as total_units'),
                DB::raw('SUM(stock_levels.quantity * products.cost_price) as total_value'),
            ])
            ->get();

        return [
            'by_warehouse' => $query->map(fn ($row) => [
                'warehouse_id' => $row->warehouse_id,
                'warehouse_name' => $row->warehouse_name,
                'total_units' => (int) $row->total_units,
                'total_value' => round((float) $row->total_value, 2),
            ])->all(),
            'grand_total_value' => round((float) $query->sum('total_value'), 2),
            'grand_total_units' => (int) $query->sum('total_units'),
        ];
    }

    /**
     * Products at or below their low_stock_threshold, with per-warehouse
     * breakdown of where the shortfall actually is.
     */
    public function lowStock(?int $warehouseId = null): array
    {
        $products = Product::query()
            ->with(['stockLevels' => fn ($q) => $q->when($warehouseId, fn ($qq) => $qq->where('warehouse_id', $warehouseId))])
            ->withSum(['stockLevels as filtered_stock' => fn ($q) => $q->when($warehouseId, fn ($qq) => $qq->where('warehouse_id', $warehouseId))], 'quantity')
            ->where('is_active', true)
            ->get()
            ->filter(fn (Product $p) => (int) ($p->filtered_stock ?? 0) <= $p->low_stock_threshold)
            ->values();

        return $products->map(fn (Product $p) => [
            'product_id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'threshold' => $p->low_stock_threshold,
            'current_stock' => (int) ($p->filtered_stock ?? 0),
            'by_warehouse' => $p->stockLevels->map(fn (StockLevel $sl) => [
                'warehouse_id' => $sl->warehouse_id,
                'quantity' => $sl->quantity,
            ])->all(),
        ])->all();
    }

    /**
     * Monthly received-purchase spend, plus a spend-by-supplier breakdown, over
     * a date range. Only counts POs that actually moved stock (status =
     * received) — a cancelled or still-draft PO isn't real spend yet.
     */
    public function purchaseTrends(?Carbon $from, ?Carbon $to): array
    {
        $from ??= now()->subMonths(6)->startOfMonth();
        $to ??= now()->endOfMonth();

        $base = PurchaseOrder::query()
            ->where('status', PurchaseOrder::STATUS_RECEIVED)
            ->whereBetween('received_at', [$from, $to]);

        $byMonth = (clone $base)
            ->selectRaw("DATE_FORMAT(received_at, '%Y-%m') as month, SUM(total_amount) as total, COUNT(*) as po_count")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $bySupplier = (clone $base)
            ->join('suppliers', 'suppliers.id', '=', 'purchase_orders.supplier_id')
            ->selectRaw('suppliers.id as supplier_id, suppliers.name as supplier_name, SUM(purchase_orders.total_amount) as total, COUNT(*) as po_count')
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderByDesc('total')
            ->get();

        return [
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'by_month' => $byMonth->map(fn ($r) => [
                'month' => $r->month,
                'total_spend' => round((float) $r->total, 2),
                'purchase_order_count' => (int) $r->po_count,
            ])->all(),
            'by_supplier' => $bySupplier->map(fn ($r) => [
                'supplier_id' => $r->supplier_id,
                'supplier_name' => $r->supplier_name,
                'total_spend' => round((float) $r->total, 2),
                'purchase_order_count' => (int) $r->po_count,
            ])->all(),
            'total_spend' => round((float) $byMonth->sum('total'), 2),
        ];
    }

    /**
     * Monthly completed-sales revenue, plus top products by quantity sold.
     * Only counts completed orders — pending/processing hasn't happened yet,
     * cancelled never will.
     */
    public function salesSummary(?Carbon $from, ?Carbon $to): array
    {
        $from ??= now()->subMonths(6)->startOfMonth();
        $to ??= now()->endOfMonth();

        $base = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$from, $to]);

        $byMonth = (clone $base)
            ->selectRaw("DATE_FORMAT(completed_at, '%Y-%m') as month, SUM(total_amount) as total, COUNT(*) as order_count")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $topProducts = (clone $base)
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->selectRaw('products.id as product_id, products.name as product_name, SUM(order_items.quantity) as units_sold, SUM(order_items.quantity * order_items.unit_price) as revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('units_sold')
            ->limit(10)
            ->get();

        return [
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'by_month' => $byMonth->map(fn ($r) => [
                'month' => $r->month,
                'total_revenue' => round((float) $r->total, 2),
                'order_count' => (int) $r->order_count,
            ])->all(),
            'top_products' => $topProducts->map(fn ($r) => [
                'product_id' => $r->product_id,
                'product_name' => $r->product_name,
                'units_sold' => (int) $r->units_sold,
                'revenue' => round((float) $r->revenue, 2),
            ])->all(),
            'total_revenue' => round((float) $byMonth->sum('total'), 2),
        ];
    }

    /** Movement volume per warehouse over a date range — how busy each location actually is. */
    public function warehousePerformance(?Carbon $from, ?Carbon $to): array
    {
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->endOfDay();

        $rows = StockMovement::query()
            ->join('warehouses', 'warehouses.id', '=', 'stock_movements.warehouse_id')
            ->whereBetween('stock_movements.created_at', [$from, $to])
            ->selectRaw(
                "warehouses.id as warehouse_id, warehouses.name as warehouse_name,
                 SUM(CASE WHEN stock_movements.type = 'purchase_received' THEN stock_movements.quantity_change ELSE 0 END) as units_received,
                 SUM(CASE WHEN stock_movements.type = 'sale_deduction' THEN -stock_movements.quantity_change ELSE 0 END) as units_sold,
                 COUNT(*) as movement_count"
            )
            ->groupBy('warehouses.id', 'warehouses.name')
            ->orderByDesc('movement_count')
            ->get();

        return [
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'warehouses' => $rows->map(fn ($r) => [
                'warehouse_id' => $r->warehouse_id,
                'warehouse_name' => $r->warehouse_name,
                'units_received' => (int) $r->units_received,
                'units_sold' => (int) $r->units_sold,
                'movement_count' => (int) $r->movement_count,
            ])->all(),
        ];
    }
}
