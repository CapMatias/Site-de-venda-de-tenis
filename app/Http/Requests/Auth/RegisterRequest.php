<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\BrazilianMobile;
use App\Rules\Turnstile;
use App\Rules\ValidCpf;
use App\Support\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', Rule::unique(User::class)],
            'cpf' => ['required', new ValidCpf, Rule::unique(User::class, 'cpf')],
            'phone' => ['required', new BrazilianMobile],
            'birth_date' => ['nullable', 'date', 'before:-13 years', 'after:1900-01-01'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
            'marketing_opt_in' => ['boolean'],
            'turnstile' => Turnstile::rules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cpf.unique' => 'Já existe uma conta com este CPF. Tente entrar ou recuperar a senha.',
            'email.unique' => 'Já existe uma conta com este e-mail. Tente entrar ou recuperar a senha.',
            'terms.accepted' => 'Para criar a conta, aceite os Termos de uso e a Política de privacidade.',
            'birth_date.before' => 'É preciso ter pelo menos 13 anos para criar uma conta.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'cpf' => Cpf::digits($this->input('cpf')),
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')),
            'marketing_opt_in' => $this->boolean('marketing_opt_in'),
        ]);
    }
}
