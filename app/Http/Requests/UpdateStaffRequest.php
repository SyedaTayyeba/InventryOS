<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            // Still excludes 'company_owner' and 'platform_admin' — ownership
            // transfer and platform-admin creation aren't self-service actions.
            'role' => ['sometimes', 'required', 'in:inventory_manager,warehouse_staff,sales_staff'],
            'is_active' => ['sometimes', 'boolean'],
            'warehouse_ids' => ['sometimes', 'array'],
            'warehouse_ids.*' => ['integer', 'exists:warehouses,id'],
        ];
    }
}
