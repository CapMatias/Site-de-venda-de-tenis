<?php

namespace App\Actions\Checkout;

use App\Contracts\PaymentProvider;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Daily at 03:00 (docs/04): payments of the last 48 h are compared with the gateway and synced.
 * shortcut: divergences only go to the log; list them in the admin dashboard in Phase 6.
 */
class ReconcilePayments
{
    public function __construct(
        private PaymentProvider $provider,
        private SyncPayment $sync,
    ) {}

    public function __invoke(): int
    {
        $diverged = 0;

        Payment::query()
            ->whereNotNull('provider_id')
            ->where('created_at', '>=', now()->subHours(48))
            ->each(function (Payment $payment) use (&$diverged) {
                try {
                    $remote = $this->provider->find((string) $payment->provider_id);
                } catch (Throwable $e) {
                    report($e);

                    return;
                }
                if ($remote->status !== $payment->status) {
                    $diverged++;
                    Log::warning('Payment diverged from the gateway; syncing.', [
                        'payment' => $payment->id, 'ours' => $payment->status->value, 'gateway' => $remote->status->value,
                    ]);
                    ($this->sync)($remote);
                }
            });

        return $diverged;
    }
}
