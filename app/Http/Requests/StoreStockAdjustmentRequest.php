<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Fine-grained check happens in the policy/controller (warehouse access);
        // this just confirms the role is allowed to touch inventory at all.
        return $this->user()->hasRole('company_owner', 'inventory_manager', 'warehouse_staff');
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            // Signed integer: positive to add stock, negative to remove.
            // Zero is rejected — it's not a movement.
            'quantity_change' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity_change.not_in' => 'The quantity change must be a non-zero number.',
        ];
    }
}
