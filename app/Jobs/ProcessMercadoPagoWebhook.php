<?php

namespace App\Jobs;

use App\Actions\Checkout\SyncPayment;
use App\Contracts\PaymentProvider;
use App\Mail\AdminAlertMail;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Never trusts the webhook body: the payment is fetched from the API and then applied (docs/04). */
class ProcessMercadoPagoWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public int $webhookEventId) {}

    public function handle(PaymentProvider $provider, SyncPayment $sync): void
    {
        $event = WebhookEvent::query()->findOrFail($this->webhookEventId);
        if ($event->processed_at !== null) {
            return;
        }

        $sync($provider->find((string) data_get($event->payload, 'data.id')));
        $event->update(['processed_at' => now()]);
    }

    /** All retries failed: the shop is told, and the daily reconciliation catches the payment up. */
    public function failed(\Throwable $e): void
    {
        AdminAlertMail::notify('Falha ao processar webhook do Mercado Pago', [
            "Evento interno #{$this->webhookEventId}: {$e->getMessage()}",
            'A conciliação diária das 03:00 vai sincronizar o pagamento.',
        ]);
    }
}
