<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\BrazilianMobile;
use App\Rules\ValidCpf;
use App\Support\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            // CPF can be filled once (e.g. Google sign-up) but never changed by the customer.
            'cpf' => $user->cpf ? ['prohibited'] : ['nullable', new ValidCpf, Rule::unique(User::class, 'cpf')],
            'phone' => ['nullable', new BrazilianMobile],
            'birth_date' => ['nullable', 'date', 'before:-13 years', 'after:1900-01-01'],
            'marketing_opt_in' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['cpf.prohibited' => 'O CPF não pode ser alterado. Fale com o atendimento se houver erro.'];
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')) ?: null,
            'marketing_opt_in' => $this->boolean('marketing_opt_in'),
        ];
        if ($this->filled('cpf')) {
            $data['cpf'] = Cpf::digits($this->input('cpf'));
        } else {
            $this->request->remove('cpf');
        }
        $this->merge($data);
    }
}
