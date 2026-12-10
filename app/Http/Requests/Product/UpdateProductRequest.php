<?php

namespace App\Http\Requests\Product;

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
            'name' => ['sometimes', 'string', 'max:255'],
            'category_id' => ['sometimes', 'exists:categories,id'],
            'description' => ['sometimes', 'nullable', 'string'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'size' => ['sometimes', 'nullable', 'string', 'max:50'],
            'condition' => ['sometimes', Rule::in(['brand_new', 'like_new', 'used_good', 'heavily_used'])],
            'price' => ['sometimes', 'integer', 'min:1000'],
            'original_price' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_negotiable' => ['sometimes', 'boolean'],
            'remove_images' => ['sometimes', 'array'],
            'remove_images.*' => ['string'],
        ];
    }
}
