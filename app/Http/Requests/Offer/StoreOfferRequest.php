<?php

namespace App\Http\Requests\Offer;

use Illuminate\Foundation\Http\FormRequest;

class StoreOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'offered_price' => ['required', 'integer', 'min:1000', 'max:'.($product?->price ?? PHP_INT_MAX)],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }
}
