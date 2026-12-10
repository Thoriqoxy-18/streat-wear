<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason_code' => ['required', Rule::in(['not_as_described', 'damaged', 'not_received', 'other'])],
            'reason' => ['nullable', 'string', 'max:1000'],
            'evidence' => ['nullable', 'array', 'max:3'],
            'evidence.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ];
    }
}
