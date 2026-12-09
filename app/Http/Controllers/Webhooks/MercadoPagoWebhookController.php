<?php

namespace App\Http\Controllers\Webhooks;

use App\Contracts\PaymentProvider;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessMercadoPagoWebhook;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** POST /webhooks/mercadopago — signature checked, stored once, processed in the queue, 200 right away. */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentProvider $provider): Response
    {
        abort_unless($provider->verifyWebhook($request), 401);

        $type = (string) ($request->input('type') ?? $request->query('type', ''));
        $paymentId = (string) ($request->input('data.id') ?? $request->query('data_id', ''));
        if ($type !== 'payment' || $paymentId === '') {
            return response('', 200); // other topics are not used
        }

        // Retries of the same notification share its id: the unique key drops duplicates.
        $event = WebhookEvent::query()->firstOrCreate(
            ['provider' => 'mercadopago', 'external_id' => (string) ($request->input('id') ?? $request->header('x-request-id')), 'type' => $type],
            ['payload' => [...$request->all(), 'data' => ['id' => $paymentId]]],
        );
        if ($event->wasRecentlyCreated) {
            ProcessMercadoPagoWebhook::dispatch($event->id);
        }

        return response('', 200);
    }
}
