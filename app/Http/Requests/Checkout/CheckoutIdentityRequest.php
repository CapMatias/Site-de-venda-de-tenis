<?php

namespace App\Http\Requests\Checkout;

use App\Models\User;
use App\Rules\BrazilianMobile;
use App\Rules\ValidCpf;
use App\Support\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Step 1: CPF and mobile are needed by the gateway and its antifraud (docs/05 §5.2). */
class CheckoutIdentityRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // CPF is set once and never changed by the customer.
            'cpf' => $this->user()?->cpf ? ['prohibited'] : ['required', new ValidCpf, Rule::unique(User::class, 'cpf')],
            'phone' => ['required', new BrazilianMobile],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cpf.required' => 'Informe seu CPF.',
            'cpf.unique' => 'Já existe uma conta com este CPF.',
            'phone.required' => 'Informe seu celular com DDD.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'cpf' => $this->filled('cpf') ? Cpf::digits($this->input('cpf')) : null,
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')) ?: null,
        ]));
    }
}
