<?php

namespace App\Contracts;

use App\Data\CardData;
use App\Data\NormalizedPayment;
use App\Data\Payer;
use App\Exceptions\PaymentFailed;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Payment gateway (docs/04). Amounts always come from orders.total_cents, never from the browser.
 * refund() joins this contract with the admin refunds in Phase 6.
 *
 * @throws PaymentFailed from every call that reaches the gateway
 */
interface PaymentProvider
{
    public function createPix(Order $order, Payer $payer, int $expiresInMinutes, string $idempotencyKey): NormalizedPayment;

    public function createCard(Order $order, Payer $payer, CardData $card, string $idempotencyKey): NormalizedPayment;

    public function createBoleto(Order $order, Payer $payer, int $dueInDays, string $idempotencyKey): NormalizedPayment;

    /** Preference for the Wallet Brick (Mercado Pago balance, saved cards, credit). */
    public function createWallet(Order $order, Payer $payer): string;

    public function find(string $providerId): NormalizedPayment;

    public function cancel(string $providerId): void;

    /** Full refund when $amountCents is null. Returns the gateway refund id. */
    public function refund(string $providerId, ?int $amountCents, string $idempotencyKey): string;

    public function verifyWebhook(Request $request): bool;
}
