<?php

namespace App\Services\Providers;

use App\Contracts\PaymentProvider;
use App\Data\CardData;
use App\Data\NormalizedPayment;
use App\Data\Payer;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailed;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Mercado Pago Checkout Transparente over the REST API (POST /v1/payments, /checkout/preferences).
 * Card data is tokenized by the Card Payment Brick in the browser; only the token reaches us.
 */
class MercadoPagoPaymentProvider implements PaymentProvider
{
    private const BASE_URL = 'https://api.mercadopago.com';

    public function createPix(Order $order, Payer $payer, int $expiresInMinutes, string $idempotencyKey): NormalizedPayment
    {
        return $this->createPayment($order, $payer, $idempotencyKey, [
            'payment_method_id' => 'pix',
            'date_of_expiration' => now()->addMinutes($expiresInMinutes)->format('Y-m-d\TH:i:s.vP'),
        ]);
    }

    public function createCard(Order $order, Payer $payer, CardData $card, string $idempotencyKey): NormalizedPayment
    {
        return $this->createPayment($order, $payer, $idempotencyKey, array_filter([
            'token' => $card->token,
            'installments' => $card->installments,
            'payment_method_id' => $card->paymentMethodId,
            'issuer_id' => $card->issuerId,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    public function createBoleto(Order $order, Payer $payer, int $dueInDays, string $idempotencyKey): NormalizedPayment
    {
        return $this->createPayment($order, $payer, $idempotencyKey, [
            'payment_method_id' => 'bolbradesco',
            'date_of_expiration' => now()->addDays($dueInDays)->endOfDay()->format('Y-m-d\TH:i:s.vP'),
        ]);
    }

    public function createWallet(Order $order, Payer $payer): string
    {
        $back = route('checkout.order', $order);

        return (string) $this->send(fn () => $this->http()->post('/checkout/preferences', [
            'purpose' => 'wallet_purchase',
            'external_reference' => (string) $order->id,
            'items' => [[
                'id' => $order->number,
                'title' => "Pedido {$order->number}",
                'quantity' => 1,
                'currency_id' => 'BRL',
                'unit_price' => $order->total_cents / 100,
            ]],
            'payer' => ['email' => $payer->email],
            'payment_methods' => ['installments' => Money::installments($order->total_cents)['count']],
            'back_urls' => ['success' => $back, 'pending' => $back, 'failure' => $back],
            'auto_return' => 'approved',
        ]))->json('id');
    }

    public function find(string $providerId): NormalizedPayment
    {
        /** @var array<string, mixed> $payment */
        $payment = $this->send(fn () => $this->http()->get("/v1/payments/{$providerId}"))->json();

        return $this->normalize($payment);
    }

    public function cancel(string $providerId): void
    {
        $this->send(fn () => $this->http()
            ->withHeaders(['X-Idempotency-Key' => "cancel-{$providerId}"])
            ->put("/v1/payments/{$providerId}", ['status' => 'cancelled']));
    }

    /**
     * x-signature = "ts=…,v1=…"; v1 = HMAC-SHA256(secret, "id:{data.id};request-id:{x-request-id};ts:{ts};").
     * PHP turns the query key "data.id" into "data_id".
     */
    /** POST /v1/payments/{id}/refunds: empty body = full refund, {"amount"} = partial. */
    public function refund(string $providerId, ?int $amountCents, string $idempotencyKey): string
    {
        $body = $amountCents === null ? (object) [] : ['amount' => round($amountCents / 100, 2)];

        return (string) $this->send(fn () => $this->http()
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->post("/v1/payments/{$providerId}/refunds", $body))->json('id');
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = (string) config('services.mercadopago.webhook_secret');
        $parts = [];
        foreach (explode(',', (string) $request->header('x-signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[trim($key)] = trim($value);
        }
        if ($secret === '' || ($parts['v1'] ?? '') === '' || ($parts['ts'] ?? '') === '') {
            return false;
        }

        $dataId = (string) ($request->query('data_id') ?? $request->input('data.id', ''));
        $manifest = collect([
            'id' => ctype_alnum($dataId) ? strtolower($dataId) : $dataId,
            'request-id' => (string) $request->header('x-request-id'),
            'ts' => $parts['ts'],
        ])->filter(fn (string $value) => $value !== '')->map(fn (string $value, string $key) => "{$key}:{$value};")->implode('');

        return hash_equals(hash_hmac('sha256', $manifest, $secret), $parts['v1']);
    }

    /** @param  array<string, mixed>  $method */
    private function createPayment(Order $order, Payer $payer, string $idempotencyKey, array $method): NormalizedPayment
    {
        $order->loadMissing('items');
        $phone = $payer->phone;

        $body = [
            'transaction_amount' => $order->total_cents / 100,
            'description' => "Pedido {$order->number} - ".config('brand.name'),
            'external_reference' => (string) $order->id,
            'payer' => [
                'email' => $payer->email,
                'first_name' => $payer->firstName,
                'last_name' => $payer->lastName,
                'identification' => ['type' => 'CPF', 'number' => $payer->cpf],
                'address' => $payer->address,
            ],
            // Antifraud (docs/04): buyer, items, shipping address and IP.
            'additional_info' => [
                'ip_address' => $order->customer_ip,
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'id' => $item->sku,
                    'title' => "{$item->product_name} {$item->color_name} {$item->size}",
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_cents / 100,
                ])->all(),
                'payer' => [
                    'first_name' => $payer->firstName,
                    'last_name' => $payer->lastName,
                    'phone' => ['area_code' => substr($phone, 0, 2), 'number' => substr($phone, 2)],
                ],
                'shipments' => ['receiver_address' => [
                    'zip_code' => $payer->address['zip_code'],
                    'street_name' => $payer->address['street_name'],
                    'street_number' => $payer->address['street_number'],
                    'city_name' => $payer->address['city'],
                    'state_name' => $payer->address['federal_unit'],
                ]],
            ],
            ...$method,
        ];

        /** @var array<string, mixed> $payment */
        $payment = $this->send(fn () => $this->http()->withHeaders(['X-Idempotency-Key' => $idempotencyKey])->post('/v1/payments', $body))->json();

        return $this->normalize($payment);
    }

    /** @param  array<string, mixed>  $p */
    private function normalize(array $p): NormalizedPayment
    {
        $type = $p['payment_type_id'] ?? null;
        $method = match (true) {
            ($p['payment_method_id'] ?? null) === 'pix' => PaymentMethod::Pix,
            $type === 'ticket' => PaymentMethod::Boleto,
            $type === 'credit_card' => PaymentMethod::CreditCard,
            $type === 'debit_card' => PaymentMethod::DebitCard,
            default => PaymentMethod::Wallet,
        };
        $detail = (string) ($p['status_detail'] ?? '');
        $status = match ($p['status'] ?? null) {
            'approved' => PaymentStatus::Approved,
            'authorized', 'in_process', 'in_mediation' => PaymentStatus::InProcess,
            'rejected' => PaymentStatus::Rejected,
            'cancelled' => $detail === 'expired' ? PaymentStatus::Expired : PaymentStatus::Cancelled,
            'refunded' => PaymentStatus::Refunded,
            'charged_back' => PaymentStatus::ChargedBack,
            default => PaymentStatus::Pending,
        };
        /** @var array<string, mixed> $pix */
        $pix = Arr::get($p, 'point_of_interaction.transaction_data', []);
        $reference = $p['external_reference'] ?? null;

        return new NormalizedPayment(
            providerId: (string) $p['id'],
            orderId: is_numeric($reference) ? (int) $reference : null,
            status: $status,
            statusDetail: $detail,
            method: $method,
            amountCents: (int) round((float) ($p['transaction_amount'] ?? 0) * 100),
            installments: max(1, (int) ($p['installments'] ?? 1)),
            cardBrand: $method->isCard() ? (string) ($p['payment_method_id'] ?? '') : null,
            cardLast4: Arr::get($p, 'card.last_four_digits'),
            pixQrCode: $pix['qr_code'] ?? null,
            pixQrBase64: $pix['qr_code_base64'] ?? null,
            boletoUrl: $method === PaymentMethod::Boleto ? Arr::get($p, 'transaction_details.external_resource_url') : null,
            boletoBarcode: $method === PaymentMethod::Boleto ? (Arr::get($p, 'transaction_details.digitable_line') ?? Arr::get($p, 'barcode.content')) : null,
            expiresAt: isset($p['date_of_expiration']) ? Carbon::parse((string) $p['date_of_expiration']) : null,
            // Never store payer or card details (LGPD / PCI); the QR code has its own columns.
            raw: Arr::except($p, ['payer', 'card', 'additional_info', 'point_of_interaction']),
        );
    }

    private function http(): PendingRequest
    {
        $token = (string) config('services.mercadopago.access_token');
        if ($token === '') {
            throw new PaymentFailed('Mercado Pago is not configured (MP_ACCESS_TOKEN).');
        }

        return Http::baseUrl(self::BASE_URL)->withToken($token)->acceptJson()->timeout(15);
    }

    /** @param  callable(): Response  $request */
    private function send(callable $request): Response
    {
        try {
            return $request()->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new PaymentFailed($e->getMessage(), previous: $e);
        }
    }
}
