<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receiver_id' => ['required', 'integer', 'exists:users,id', 'different:user.id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'message' => ['required', 'string', 'max:1000'],
        ];
    }
}
