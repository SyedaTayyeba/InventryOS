<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'contact_person' => $this->contact_person,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'payment_terms' => $this->payment_terms,
            'is_active' => $this->is_active,
            'purchase_order_count' => $this->when(
                isset($this->purchase_orders_count),
                $this->purchase_orders_count
            ),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
