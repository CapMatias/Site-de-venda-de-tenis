<?php

namespace App\Http\Requests\Checkout;

use App\Data\CardData;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Card fields come from the Card Payment Brick: a token, never the card number. */
class PayOrderRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $card = 'required_if:method,credit_card,debit_card';

        return [
            'method' => ['required', Rule::in(['pix', 'boleto', 'credit_card', 'debit_card'])],
            'token' => [$card, 'nullable', 'string', 'max:255'],
            'installments' => [$card, 'nullable', 'integer', 'min:1', 'max:24'],
            'payment_method_id' => [$card, 'nullable', 'string', 'max:40'],
            'issuer_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['method.*' => 'Escolha como quer pagar.', '*.required_if' => 'Preencha os dados do cartão.'];
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->string('method')->toString());
    }

    public function card(): ?CardData
    {
        return $this->paymentMethod()->isCard()
            ? new CardData(
                $this->string('token')->toString(),
                $this->integer('installments', 1),
                $this->string('payment_method_id')->toString(),
                $this->filled('issuer_id') ? $this->string('issuer_id')->toString() : null,
            )
            : null;
    }
}
