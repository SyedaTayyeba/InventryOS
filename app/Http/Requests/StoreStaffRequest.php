<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\User::class);
    }

    public function rules(): array
    {
        $companyId = $this->user()->company_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->where('company_id', $companyId),
            ],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            // Owners can't be created through this endpoint — only via company
            // registration. A company always has exactly the owners created at
            // signup unless that's deliberately expanded later.
            'role' => ['required', Rule::in(['inventory_manager', 'warehouse_staff', 'sales_staff'])],
            'warehouse_ids' => ['sometimes', 'array'],
            'warehouse_ids.*' => [
                'integer',
                Rule::exists('warehouses', 'id')->where('company_id', $companyId),
            ],
        ];
    }
}
