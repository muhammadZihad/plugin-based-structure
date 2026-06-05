<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cart_token' => ['required', 'string'],
            'gateway' => ['required', 'string'],
            'payment' => ['array'],
        ];
    }
}
