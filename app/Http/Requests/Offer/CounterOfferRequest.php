<?php

namespace App\Http\Requests\Offer;

use Illuminate\Foundation\Http\FormRequest;

class CounterOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'counter_price' => ['required', 'integer', 'min:1000'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }
}
