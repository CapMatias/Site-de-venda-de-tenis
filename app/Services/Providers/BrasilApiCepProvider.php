<?php

namespace App\Services\Providers;

use App\Contracts\CepProvider;
use App\Data\CepResult;
use App\Exceptions\CepLookupFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** https://brasilapi.com.br — fallback CEP source. */
class BrasilApiCepProvider implements CepProvider
{
    public function lookup(string $cep): ?CepResult
    {
        try {
            $response = Http::timeout(3)->acceptJson()->get("https://brasilapi.com.br/api/cep/v1/{$cep}");
        } catch (ConnectionException $e) {
            throw new CepLookupFailed('BrasilAPI unreachable', previous: $e);
        }

        if ($response->status() === 404) {
            return null;
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new CepLookupFailed("BrasilAPI HTTP {$response->status()}");
        }

        $data = $response->json();

        return new CepResult(
            cep: $cep,
            street: (string) ($data['street'] ?? ''),
            neighborhood: (string) ($data['neighborhood'] ?? ''),
            city: (string) ($data['city'] ?? ''),
            state: (string) ($data['state'] ?? ''),
        );
    }
}
