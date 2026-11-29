<?php

namespace App\Http\Requests\Cart;

use App\Enums\ShippingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CartShippingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cep' => ['required', 'regex:/^\d{5}-?\d{3}$/'],
            'service' => ['nullable', Rule::enum(ShippingService::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['cep.required' => 'Digite o CEP.', 'cep.regex' => 'CEP inválido. Use o formato 00000-000.'];
    }
}
