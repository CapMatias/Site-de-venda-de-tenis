<?php

namespace App\Http\Requests\Checkout;

use App\Enums\ShippingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutDeliveryRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()?->id)],
            'service' => ['nullable', Rule::enum(ShippingService::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['address_id.*' => 'Escolha um endereço de entrega.'];
    }
}
