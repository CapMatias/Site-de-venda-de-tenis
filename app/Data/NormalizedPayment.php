<?php

namespace App\Data;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Support\Carbon;

/** A gateway payment mapped to our enums. */
final readonly class NormalizedPayment
{
    /** @param  array<string, mixed>  $raw  gateway response without payer and card data */
    public function __construct(
        public string $providerId,
        public ?int $orderId,
        public PaymentStatus $status,
        public string $statusDetail,
        public PaymentMethod $method,
        public int $amountCents,
        public int $installments = 1,
        public ?string $cardBrand = null,
        public ?string $cardLast4 = null,
        public ?string $pixQrCode = null,
        public ?string $pixQrBase64 = null,
        public ?string $boletoUrl = null,
        public ?string $boletoBarcode = null,
        public ?Carbon $expiresAt = null,
        public array $raw = [],
    ) {}

    /** @return array<string, mixed> columns of the `payments` table */
    public function toPaymentAttributes(): array
    {
        return [
            'provider' => 'mercadopago',
            'provider_id' => $this->providerId,
            'method' => $this->method,
            'status' => $this->status,
            'amount_cents' => $this->amountCents,
            'installments' => $this->installments,
            'card_brand' => $this->cardBrand,
            'card_last4' => $this->cardLast4,
            'pix_qr_code' => $this->pixQrCode,
            'pix_qr_base64' => $this->pixQrBase64,
            'boleto_url' => $this->boletoUrl,
            'boleto_barcode' => $this->boletoBarcode,
            'expires_at' => $this->expiresAt,
            'raw_response' => $this->raw,
        ];
    }
}
