<?php

namespace App\Http\Requests\Account;

use App\Actions\AfterSales\RequestReturn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReturnRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'motive' => ['required', Rule::in(array_keys(RequestReturn::MOTIVES))],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.desired_variant_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motive.*' => 'Escolha o motivo.',
            'reason.*' => 'Conte em poucas palavras o que aconteceu.',
            'items.*' => 'Escolha pelo menos um item.',
        ];
    }

    /** @return array<int, array{quantity: int, desired_variant_id: ?int}> */
    public function lines(): array
    {
        $lines = [];
        foreach ((array) $this->input('items', []) as $item) {
            $lines[(int) $item['order_item_id']] = [
                'quantity' => (int) $item['quantity'],
                'desired_variant_id' => isset($item['desired_variant_id']) ? (int) $item['desired_variant_id'] : null,
            ];
        }

        return $lines;
    }
}
