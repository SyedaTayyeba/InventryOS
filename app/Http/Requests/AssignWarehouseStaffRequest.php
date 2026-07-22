<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignWarehouseStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assignStaff', $this->route('warehouse'));
    }

    public function rules(): array
    {
        $companyId = $this->user()->company_id;

        return [
            'user_ids' => ['required', 'array'],
            'user_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where('company_id', $companyId),
            ],
        ];
    }
}
