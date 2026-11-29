<?php

namespace App\Services\Providers;

use App\Contracts\ShippingProvider;
use App\Data\Package;
use App\Data\ShippingQuote;
use App\Enums\ShippingService;
use App\Exceptions\ShippingUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Official Correios API, for stores with a contract and posting card (docs/05 §5.1).
 * Token: POST /token/v1/autentica/cartaopostagem · Price: GET /preco/v1/nacional/{code} (pcFinal)
 * · Days: GET /prazo/v1/nacional/{code} (prazoEntrega). Homologation host: apihom.correios.com.br.
 */
class CorreiosShippingProvider implements ShippingProvider
{
    private const TOKEN_CACHE_KEY = 'correios:token';

    public function quote(string $toCep, array $packages, int $declaredValueCents): array
    {
        /** @var array<string, string|null> $config */
        $config = config('services.correios');
        $origin = (string) config('services.shipping.origin_cep');
        if (blank($config['user'] ?? null) || blank($config['access_code'] ?? null) || blank($config['postcard'] ?? null) || blank($origin)) {
            throw new ShippingUnavailable('Correios is not configured (CORREIOS_* / SHIPPING_ORIGIN_CEP).');
        }

        // shortcut: the declared value is not sent (it needs the contract's "valor declarado" additional
        // service code); add vlDeclarado + servicosAdicionais once the contract defines them.
        $quotes = [];
        try {
            $token = $this->token($config);
            foreach ([ShippingService::Pac, ShippingService::Sedex] as $service) {
                $code = (string) $config["{$service->value}_code"];
                try {
                    $price = 0;
                    foreach ($packages as $package) {
                        $price += $this->price($token, $code, $origin, $toCep, $package, $config);
                    }
                    $quotes[] = new ShippingQuote($service, $price, $this->days($token, $code, $origin, $toCep));
                } catch (RequestException) {
                    continue; // service not offered on this route; the other may be
                }
            }
        } catch (ConnectionException|RequestException $e) {
            throw new ShippingUnavailable($e->getMessage(), previous: $e);
        }

        if ($quotes === []) {
            throw new ShippingUnavailable("Correios returned no PAC/SEDEX for {$toCep}.");
        }

        return $quotes;
    }

    /** @param  array<string, string|null>  $config */
    private function price(string $token, string $code, string $origin, string $toCep, Package $package, array $config): int
    {
        $query = array_filter([
            'cepOrigem' => $origin,
            'cepDestino' => $toCep,
            'psObjeto' => $package->weightGrams,
            'tpObjeto' => 2, // box
            'comprimento' => $package->lengthCm,
            'largura' => $package->widthCm,
            'altura' => $package->heightCm,
            'nuContrato' => $config['contract'] ?? null,
            'nuDR' => $config['dr'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        // "pcFinal": "1.234,56"
        $value = (string) $this->http($token)->get("/preco/v1/nacional/{$code}", $query)->json('pcFinal');

        return (int) round((float) str_replace(['.', ','], ['', '.'], $value) * 100);
    }

    private function days(string $token, string $code, string $origin, string $toCep): int
    {
        return (int) $this->http($token)
            ->get("/prazo/v1/nacional/{$code}", ['cepOrigem' => $origin, 'cepDestino' => $toCep])
            ->json('prazoEntrega');
    }

    private function http(string $token): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withToken($token)
            ->acceptJson()
            ->timeout(5)
            ->retry(2, 200, fn (Throwable $e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && $e->response->serverError()));
    }

    /** @param  array<string, string|null>  $config */
    private function token(array $config): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached)) {
            return $cached;
        }

        $response = Http::baseUrl($this->baseUrl())
            ->withBasicAuth((string) $config['user'], (string) $config['access_code'])
            ->acceptJson()
            ->timeout(5)
            ->post('/token/v1/autentica/cartaopostagem', ['numero' => (string) $config['postcard']])
            ->throw();

        $token = (string) $response->json('token');
        $expiresAt = $response->json('expiraEm') ? Carbon::parse((string) $response->json('expiraEm')) : now()->addMinutes(30);
        Cache::put(self::TOKEN_CACHE_KEY, $token, $expiresAt->subMinutes(5));

        return $token;
    }

    private function baseUrl(): string
    {
        return config('services.correios.env') === 'production'
            ? 'https://api.correios.com.br'
            : 'https://apihom.correios.com.br';
    }
}
