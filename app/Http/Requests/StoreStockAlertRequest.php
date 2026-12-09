<?php

namespace App\Http\Requests;

use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', 'exists:variants,id'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'turnstile' => Turnstile::rules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user() && ! $this->filled('email')) {
            $this->merge(['email' => $this->user()->email]);
        }
    }
}
