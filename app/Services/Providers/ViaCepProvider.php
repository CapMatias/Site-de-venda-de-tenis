<?php

namespace App\Services\Providers;

use App\Contracts\CepProvider;
use App\Data\CepResult;
use App\Exceptions\CepLookupFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** https://viacep.com.br — primary CEP source. */
class ViaCepProvider implements CepProvider
{
    public function lookup(string $cep): ?CepResult
    {
        try {
            $response = Http::timeout(3)->acceptJson()->get("https://viacep.com.br/ws/{$cep}/json/");
        } catch (ConnectionException $e) {
            throw new CepLookupFailed('ViaCEP unreachable', previous: $e);
        }

        if ($response->status() === 400) {
            return null; // malformed CEP
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new CepLookupFailed("ViaCEP HTTP {$response->status()}");
        }

        $data = $response->json();
        if (! empty($data['erro'])) {
            return null;
        }

        return new CepResult(
            cep: $cep,
            street: (string) ($data['logradouro'] ?? ''),
            neighborhood: (string) ($data['bairro'] ?? ''),
            city: (string) ($data['localidade'] ?? ''),
            state: (string) ($data['uf'] ?? ''),
            ibgeCode: isset($data['ibge']) ? (string) $data['ibge'] : null,
        );
    }
}
