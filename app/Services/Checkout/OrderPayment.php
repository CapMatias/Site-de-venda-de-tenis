<?php

namespace App\Services\Checkout;

use App\Contracts\PaymentProvider;
use App\Data\CardData;
use App\Data\Payer;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailed;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Money;
use App\Services\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Starts a charge for an order (docs/04 "Fluxo da etapa Pagamento"). It only records what the
 * gateway answered: the order becomes paid exclusively through SyncPayment (webhook + API check).
 */
class OrderPayment
{
    public const MAX_CARD_ATTEMPTS = 3;

    public function __construct(
        private PaymentProvider $provider,
        private Settings $settings,
    ) {}

    /** @throws ValidationException */
    public function pay(Order $order, PaymentMethod $method, ?CardData $card = null): Payment
    {
        $this->prepare($order, $method);

        if ($method->isCard()) {
            if ($card === null) {
                throw ValidationException::withMessages(['method' => 'Preencha os dados do cartão.']);
            }
            if ($order->cardAttempts() >= self::MAX_CARD_ATTEMPTS) {
                throw ValidationException::withMessages(['method' => 'Você atingiu o limite de 3 tentativas com cartão neste pedido. Pague com Pix ou boleto.']);
            }
            if ($card->installments > Money::installments($order->total_cents)['count']) {
                throw ValidationException::withMessages(['method' => 'Número de parcelas indisponível para este valor.']);
            }
        }

        $payer = Payer::fromOrder($order);
        $key = "order-{$order->id}-".($order->payments()->count() + 1); // id do pedido + tentativa

        try {
            $result = match ($method) {
                PaymentMethod::Pix => $this->provider->createPix($order, $payer, $this->settings->int('pix_expires_minutes'), $key),
                PaymentMethod::Boleto => $this->provider->createBoleto($order, $payer, $this->settings->int('boleto_due_days'), $key),
                PaymentMethod::CreditCard, PaymentMethod::DebitCard => $this->provider->createCard($order, $payer, $card, $key),
                PaymentMethod::Wallet => throw new \LogicException('Wallet payments start in the Wallet Brick.'),
            };
        } catch (PaymentFailed $e) {
            report($e);

            throw ValidationException::withMessages(['method' => 'Não conseguimos falar com o meio de pagamento agora. Tente de novo em instantes.']);
        }

        $payment = $order->payments()->create($result->toPaymentAttributes());

        Mail::to($order->user)->queue(new OrderUpdateMail($order, $payment->status === PaymentStatus::Rejected ? 'declined' : 'received'));

        return $payment;
    }

    /** Preference id for the Wallet Brick; the payment itself arrives by webhook. */
    public function walletPreference(Order $order): string
    {
        $this->prepare($order, PaymentMethod::Wallet);

        try {
            return $this->provider->createWallet($order, Payer::fromOrder($order));
        } catch (PaymentFailed $e) {
            report($e);

            throw ValidationException::withMessages(['method' => 'O pagamento com a conta Mercado Pago está indisponível agora. Escolha outro meio.']);
        }
    }

    /** Friendly message for a declined card, by Mercado Pago's status_detail. */
    public static function declineMessage(string $statusDetail): string
    {
        return match ($statusDetail) {
            'cc_rejected_bad_filled_card_number' => 'Confira o número do cartão.',
            'cc_rejected_bad_filled_date' => 'Confira a data de validade do cartão.',
            'cc_rejected_bad_filled_security_code' => 'Confira o código de segurança do cartão.',
            'cc_rejected_bad_filled_other' => 'Confira os dados do cartão.',
            'cc_rejected_insufficient_amount' => 'O cartão não tem limite suficiente. Tente outro cartão ou pague com Pix.',
            'cc_rejected_call_for_authorize' => 'Autorize o pagamento com o banco do cartão e tente de novo.',
            'cc_rejected_card_disabled' => 'Ative o cartão com o banco emissor ou use outro cartão.',
            'cc_rejected_duplicated_payment' => 'Você já fez um pagamento com esse valor. Se precisar pagar de novo, use outro cartão ou meio.',
            'cc_rejected_max_attempts' => 'Você atingiu o limite de tentativas deste cartão. Use outro cartão ou pague com Pix.',
            default => 'O pagamento foi recusado. Tente outro cartão ou pague com Pix ou boleto.',
        };
    }

    /**
     * Checks the order can take a new charge, cancels a pending Pix/boleto so it cannot be paid
     * twice, and recalculates the total for the method ("trocar o meio recalcula o total").
     *
     * @throws ValidationException
     */
    private function prepare(Order $order, PaymentMethod $method): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            throw ValidationException::withMessages(['method' => 'Este pedido não aceita mais pagamentos.']);
        }
        if ($order->payments()->whereIn('status', [PaymentStatus::Approved, PaymentStatus::InProcess])->exists()) {
            throw ValidationException::withMessages(['method' => 'Este pedido já tem um pagamento aprovado ou em análise.']);
        }

        foreach ($order->payments()->where('status', PaymentStatus::Pending)->whereNotNull('provider_id')->get() as $pending) {
            try {
                $this->provider->cancel((string) $pending->provider_id);
            } catch (PaymentFailed $e) {
                report($e); // already expired/paid: the webhook sorts it out
            }
            $pending->update(['status' => PaymentStatus::Cancelled]);
        }

        $order->applyPaymentMethod($method);
    }
}
