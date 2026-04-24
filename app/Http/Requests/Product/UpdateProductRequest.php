<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'numeric', 'min:10000', 'max:5000000'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'stock_quantity' => ['sometimes', 'integer', 'min:1'],
            'stock_operation' => ['sometimes', Rule::in(['set', 'increment', 'decrement'])],
        ];
    }
}
