<?php

namespace App\Services;

use App\Contracts\CepProvider;
use App\Data\CepResult;
use App\Exceptions\CepLookupFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Tries each CepProvider in order (ViaCEP, then BrasilAPI). Found CEPs are cached
 * for 30 days, unknown CEPs for 1 day (docs/03 §3.8).
 */
class CepLookup
{
    /** @var list<CepProvider> */
    private array $providers;

    public function __construct(CepProvider ...$providers)
    {
        $this->providers = array_values($providers);
    }

    /** @throws CepLookupFailed when every provider is unavailable */
    public function find(string $cep): ?CepResult
    {
        $cep = preg_replace('/\D/', '', $cep) ?? '';
        if (strlen($cep) !== 8) {
            return null;
        }

        $cached = Cache::get("cep:{$cep}");
        if ($cached !== null) {
            return $cached === false ? null : new CepResult(...$cached);
        }

        $lastError = null;
        foreach ($this->providers as $provider) {
            try {
                $result = $provider->lookup($cep);
            } catch (CepLookupFailed $e) {
                Log::warning('CEP provider failed', ['provider' => $provider::class, 'error' => $e->getMessage()]);
                $lastError = $e;

                continue;
            }

            if ($result === null) {
                Cache::put("cep:{$cep}", false, now()->addDay());

                return null;
            }

            Cache::put("cep:{$cep}", [
                'cep' => $result->cep, 'street' => $result->street, 'neighborhood' => $result->neighborhood,
                'city' => $result->city, 'state' => $result->state, 'ibgeCode' => $result->ibgeCode,
            ], now()->addDays(30));

            return $result;
        }

        throw $lastError ?? new CepLookupFailed('No CEP providers configured');
    }
}
