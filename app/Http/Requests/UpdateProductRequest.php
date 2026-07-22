<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        $companyId = $this->user()->company_id;
        $productId = $this->route('product')->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'sku' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('products', 'sku')->where('company_id', $companyId)->ignore($productId),
            ],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('categories', 'id')->where('company_id', $companyId),
            ],
            'default_supplier_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('suppliers', 'id')->where('company_id', $companyId),
            ],
            'brand' => ['sometimes', 'nullable', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'unit' => ['sometimes', 'required', 'string', 'max:20'],
            'cost_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'selling_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** Cross-field check only when both prices are present in this request. */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $cost = $this->input('cost_price', $this->route('product')->cost_price);
            $selling = $this->input('selling_price', $this->route('product')->selling_price);

            if ($this->hasAny(['cost_price', 'selling_price']) && $selling < $cost) {
                $validator->errors()->add('selling_price', 'Selling price should not be lower than cost price.');
            }
        });
    }
}
