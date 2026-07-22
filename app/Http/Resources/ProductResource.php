<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'brand' => $this->brand,
            'description' => $this->description,
            'unit' => $this->unit,
            'cost_price' => (float) $this->cost_price,
            'selling_price' => (float) $this->selling_price,
            'low_stock_threshold' => $this->low_stock_threshold,
            'is_active' => $this->is_active,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'default_supplier' => $this->whenLoaded('defaultSupplier', fn () => $this->defaultSupplier ? [
                'id' => $this->defaultSupplier->id,
                'name' => $this->defaultSupplier->name,
            ] : null),
            // Only computed when the caller asked for it (index/show can opt out for speed
            // on large listings — see ProductController::index).
            'total_stock' => $this->when(isset($this->stock_levels_sum_quantity), (int) ($this->stock_levels_sum_quantity ?? 0)),
            'is_low_stock' => $this->when(
                isset($this->stock_levels_sum_quantity),
                fn () => (int) $this->stock_levels_sum_quantity <= $this->low_stock_threshold
            ),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
