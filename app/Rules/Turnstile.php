<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Cloudflare Turnstile on public forms (docs/08). Off while TURNSTILE_SECRET_KEY is empty. */
class Turnstile implements ValidationRule
{
    /** @return list<mixed> */
    public static function rules(): array
    {
        return config('services.turnstile.secret') ? ['required', 'string', 'max:2048', new self] : ['nullable'];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $ok = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ])->json('success') === true;
        } catch (ConnectionException $e) {
            // Cloudflare down must not block sales; throttling still limits abuse.
            report($e);

            return;
        }

        if (! $ok) {
            $fail('Não conseguimos confirmar que você não é um robô. Tente de novo.');
        }
    }
}
