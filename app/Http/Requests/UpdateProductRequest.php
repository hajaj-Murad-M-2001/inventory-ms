<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => [
                'sometimes', 'string', 'max:64',
                Rule::unique('products')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('product')),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'supplier_id' => [
                'nullable',
                Rule::exists('suppliers', 'id')->where('user_id', $this->user()->id),
            ],
            'reorder_level' => ['sometimes', 'integer', 'min:0'],
            'price' => ['sometimes', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }
}