<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ColorRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'sale_price' => ['nullable', 'numeric', 'min:0.01', 'lt:price'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['sale_price.lt' => 'O preço "por" precisa ser menor que o preço "de".', 'hex.regex' => 'Use o formato #RRGGBB.'];
    }
}
