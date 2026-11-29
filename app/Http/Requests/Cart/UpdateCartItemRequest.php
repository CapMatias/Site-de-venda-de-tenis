<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'quantity' => ['required_without:variant_id', 'integer', 'min:1', 'max:99'],
            'variant_id' => ['required_without:quantity', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['quantity.*' => 'Quantidade inválida.', 'variant_id.*' => 'Tamanho inválido.'];
    }
}
