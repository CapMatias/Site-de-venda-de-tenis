<?php

namespace App\Services\Providers;

use App\Contracts\ShippingProvider;
use App\Data\Package;
use App\Data\ShippingQuote;
use App\Enums\ShippingService;
use App\Exceptions\ShippingUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Melhor Envio: PAC and SEDEX without a Correios contract (docs/05 §5.1).
 * POST /api/v2/me/shipment/calculate — services 1 = PAC, 2 = SEDEX; custom_price and
 * custom_delivery_time already include the account's own fees/discounts.
 */
class MelhorEnvioShippingProvider implements ShippingProvider
{
    private const SERVICES = [1 => ShippingService::Pac, 2 => ShippingService::Sedex];

    public function quote(string $toCep, array $packages, int $declaredValueCents): array
    {
        $token = config('services.melhorenvio.token');
        $origin = config('services.shipping.origin_cep');
        if (blank($token) || blank($origin)) {
            throw new ShippingUnavailable('Melhor Envio is not configured (MELHORENVIO_TOKEN / SHIPPING_ORIGIN_CEP).');
        }

        // Insurance is per volume: split the declared value evenly.
        $insurance = round($declaredValueCents / 100 / max(1, count($packages)), 2);

        try {
            /** @var list<array<string, mixed>>|null $rows */
            $rows = Http::baseUrl($this->baseUrl())
                ->withToken((string) $token)
                ->withUserAgent((string) config('services.melhorenvio.user_agent'))
                ->acceptJson()
                ->timeout(5)
                ->retry(2, 200, fn (Throwable $e) => $this->retryable($e))
                ->post('/api/v2/me/shipment/calculate', [
                    'from' => ['postal_code' => (string) $origin],
                    'to' => ['postal_code' => $toCep],
                    'volumes' => array_map(fn (Package $p) => [
                        'width' => $p->widthCm,
                        'height' => $p->heightCm,
                        'length' => $p->lengthCm,
                        'weight' => $p->weightGrams / 1000,
                        'insurance' => $insurance,
                    ], $packages),
                    'options' => ['receipt' => false, 'own_hand' => false],
                    'services' => implode(',', array_keys(self::SERVICES)),
                ])
                ->json();
        } catch (ConnectionException|RequestException $e) {
            throw new ShippingUnavailable($e->getMessage(), previous: $e);
        }

        $quotes = [];
        foreach ($rows ?? [] as $row) {
            $service = self::SERVICES[(int) ($row['id'] ?? 0)] ?? null;
            if ($service === null || isset($row['error']) || ! isset($row['custom_price'])) {
                continue; // service not offered for this route
            }
            $quotes[] = new ShippingQuote(
                $service,
                (int) round((float) $row['custom_price'] * 100),
                (int) ($row['custom_delivery_time'] ?? $row['delivery_time'] ?? 0),
            );
        }

        if ($quotes === []) {
            throw new ShippingUnavailable("Melhor Envio returned no PAC/SEDEX for {$toCep}.");
        }

        return $quotes;
    }

    private function baseUrl(): string
    {
        return config('services.melhorenvio.env') === 'production'
            ? 'https://melhorenvio.com.br'
            : 'https://sandbox.melhorenvio.com.br';
    }

    /** One retry, only for network errors and 5xx. */
    private function retryable(Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || ($e instanceof RequestException && $e->response->serverError());
    }
}
