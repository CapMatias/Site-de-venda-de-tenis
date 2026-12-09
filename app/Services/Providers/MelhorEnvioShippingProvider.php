<?php

namespace App\Services\Providers;

use App\Contracts\ShippingProvider;
use App\Data\Package;
use App\Data\ShippingLabel;
use App\Data\ShippingQuote;
use App\Data\TrackingUpdate;
use App\Enums\ShippingService;
use App\Exceptions\ShippingUnavailable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\Variant;
use App\Services\Shipping\PackageBuilder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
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

    /** Melhor Envio only gives macro statuses (generated, posted, delivered) per label id. */
    public function track(string $reference): array
    {
        /** @var array<string, mixed>|null $label */
        $label = $this->send(fn () => $this->client()->post('/api/v2/me/shipment/tracking', ['orders' => [$reference]]))->json($reference);

        $updates = [];
        foreach (['generated_at' => 'Etiqueta gerada', 'posted_at' => 'Objeto postado', 'delivered_at' => 'Objeto entregue ao destinatário'] as $field => $text) {
            if (! empty($label[$field])) {
                $updates[] = new TrackingUpdate(
                    description: $text,
                    location: null,
                    happenedAt: Carbon::parse((string) $label[$field]),
                    posted: $field !== 'generated_at',
                    delivered: $field === 'delivered_at',
                    trackingCode: isset($label['tracking']) ? (string) $label['tracking'] : null,
                );
            }
        }

        return $updates;
    }

    /**
     * POST /cart/reverse (customer → store), then pays it with the Melhor Envio balance,
     * generates and prints it. The tracking code arrives later through track().
     */
    public function createReverseLabel(ReturnRequest $return): ShippingLabel
    {
        $order = $return->order;
        $user = $order->user;
        $address = $order->shipping_address;
        $origin = (array) config('services.shipping.origin');

        $items = $return->items()->with('orderItem.variant')->get();
        $package = app(PackageBuilder::class)->build($items->map(fn (ReturnItem $item) => [
            // The variant may have been deleted since; a standard shoe box is close enough.
            'variant' => $item->orderItem->variant ?? new Variant(['weight_grams' => 1000, 'height_cm' => 12, 'width_cm' => 20, 'length_cm' => 32]),
            'quantity' => $item->quantity,
        ])->all())[0];
        $insurance = $items->sum(fn (ReturnItem $item) => $item->orderItem->unit_cents * $item->quantity) / 100;

        $id = (string) $this->send(fn () => $this->client()->post('/api/v2/me/cart/reverse', [
            'service' => 1, // PAC
            'new_sender_mail' => $user->email,
            'new_sender_phone' => $user->phone,
            'insurance_value' => $insurance,
            'from' => [
                'name' => $address['recipient'], 'phone' => $user->phone, 'email' => $user->email, 'document' => $user->cpf,
                'address' => $address['street'], 'number' => $address['number'], 'complement' => $address['complement'] ?? '',
                'district' => $address['neighborhood'], 'city' => $address['city'], 'state_abbr' => $address['state'], 'postal_code' => $address['cep'],
            ],
            'to' => [
                'name' => config('brand.legal.company_name'),
                'company_document' => preg_replace('/\D/', '', (string) config('brand.legal.cnpj')),
                'email' => config('brand.contact.email'),
                'postal_code' => config('services.shipping.origin_cep'),
                ...$origin,
            ],
            'package' => ['weight' => $package->weightGrams / 1000, 'width' => $package->widthCm, 'height' => $package->heightCm, 'length' => $package->lengthCm],
        ]))->json('id');

        return $this->purchase($id);
    }

    /** POST /cart (store → customer) with the order's service, then pays, generates and prints it. */
    public function createLabel(Order $order): ShippingLabel
    {
        $order->loadMissing('items.variant', 'user');
        $user = $order->user;
        $address = $order->shipping_address;
        $origin = (array) config('services.shipping.origin');

        $volumes = app(PackageBuilder::class)->build($order->items->map(fn (OrderItem $item) => [
            'variant' => $item->variant ?? new Variant(['weight_grams' => 1000, 'height_cm' => 12, 'width_cm' => 20, 'length_cm' => 32]),
            'quantity' => $item->quantity,
        ])->all());

        $id = (string) $this->send(fn () => $this->client()->post('/api/v2/me/cart', [
            'service' => $order->shipping_service === ShippingService::Sedex ? 2 : 1,
            'from' => [
                'name' => config('brand.legal.company_name'),
                'company_document' => preg_replace('/\D/', '', (string) config('brand.legal.cnpj')),
                'email' => config('brand.contact.email'),
                'postal_code' => config('services.shipping.origin_cep'),
                ...$origin,
            ],
            'to' => [
                'name' => $address['recipient'], 'phone' => $user->phone, 'email' => $user->email, 'document' => $user->cpf,
                'address' => $address['street'], 'number' => $address['number'], 'complement' => $address['complement'] ?? '',
                'district' => $address['neighborhood'], 'city' => $address['city'], 'state_abbr' => $address['state'], 'postal_code' => $address['cep'],
            ],
            'products' => $order->items->map(fn (OrderItem $item) => ['name' => "{$item->product_name} {$item->color_name} {$item->size}", 'quantity' => $item->quantity, 'unitary_value' => $item->unit_cents / 100])->all(),
            'volumes' => array_map(fn ($p) => ['weight' => $p->weightGrams / 1000, 'width' => $p->widthCm, 'height' => $p->heightCm, 'length' => $p->lengthCm], $volumes),
            'options' => [
                'insurance_value' => $order->subtotal_cents / 100,
                'receipt' => false,
                'own_hand' => false,
                'reverse' => false,
                // Without an invoice the carrier gets a declaração de conteúdo.
                'non_commercial' => $order->invoice_key === null,
                ...($order->invoice_key !== null ? ['invoice' => ['key' => $order->invoice_key]] : []),
            ],
        ]))->json('id');

        return $this->purchase($id);
    }

    public function printLabels(array $labelIds): string
    {
        $url = $this->send(fn () => $this->client()->post('/api/v2/me/shipment/print', ['mode' => 'public', 'orders' => $labelIds]))->json('url');
        if (! is_string($url)) {
            throw new ShippingUnavailable('Melhor Envio did not return a print URL.');
        }

        return $url;
    }

    private function purchase(string $id): ShippingLabel
    {
        $this->send(fn () => $this->client()->post('/api/v2/me/shipment/checkout', ['orders' => [$id]]));
        $this->send(fn () => $this->client()->post('/api/v2/me/shipment/generate', ['orders' => [$id]]));
        $url = $this->send(fn () => $this->client()->post('/api/v2/me/shipment/print', ['mode' => 'public', 'orders' => [$id]]))->json('url');

        return new ShippingLabel(labelId: $id, trackingCode: null, labelUrl: is_string($url) ? $url : null);
    }

    private function client(): PendingRequest
    {
        $token = config('services.melhorenvio.token');
        if (blank($token)) {
            throw new ShippingUnavailable('Melhor Envio is not configured (MELHORENVIO_TOKEN).');
        }

        return Http::baseUrl($this->baseUrl())
            ->withToken((string) $token)
            ->withUserAgent((string) config('services.melhorenvio.user_agent'))
            ->acceptJson()
            ->timeout(10);
    }

    /** @param  callable(): Response  $request */
    private function send(callable $request): Response
    {
        try {
            return $request()->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new ShippingUnavailable($e->getMessage(), previous: $e);
        }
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
