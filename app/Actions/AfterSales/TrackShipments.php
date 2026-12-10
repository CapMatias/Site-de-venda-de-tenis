<?php

namespace App\Actions\AfterSales;

use App\Contracts\ShippingProvider;
use App\Data\TrackingUpdate;
use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Exceptions\ShippingUnavailable;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\Checkout\OrderLifecycle;

/** Every 6 h (docs/05 §5.3): tracking events of shipped orders and posted return labels. */
class TrackShipments
{
    public function __construct(
        private ShippingProvider $provider,
        private OrderLifecycle $lifecycle,
    ) {}

    public function __invoke(): int
    {
        $delivered = 0;

        Order::query()
            ->where(fn ($query) => $query
                ->where(fn ($shipped) => $shipped->where('status', OrderStatus::Shipped)->where(fn ($q) => $q->whereNotNull('shipping_label_id')->orWhereNotNull('tracking_code')))
                ->orWhere(fn ($preparing) => $preparing->where('status', OrderStatus::Preparing)->whereNotNull('shipping_label_id')))
            ->eachById(function (Order $order) use (&$delivered) {
                $updates = $this->track((string) ($order->shipping_label_id ?? $order->tracking_code));

                foreach ($updates as $update) {
                    $order->trackingEvents()->firstOrCreate(
                        ['description' => $update->description, 'happened_at' => $update->happenedAt],
                        ['status' => $update->delivered ? 'delivered' : 'in_transit', 'location' => $update->location],
                    );
                    if ($update->trackingCode !== null && $order->tracking_code === null) {
                        $order->update(['tracking_code' => $update->trackingCode]);
                    }
                }

                if ($order->status === OrderStatus::Preparing && collect($updates)->contains(fn (TrackingUpdate $update) => $update->posted)) {
                    $this->lifecycle->markShipped($order, (string) ($order->tracking_code ?? $order->shipping_label_id));
                    $order->refresh();
                }

                $arrival = collect($updates)->first(fn (TrackingUpdate $update) => $update->delivered);
                if ($arrival !== null) {
                    $this->lifecycle->markDelivered($order, $arrival->happenedAt);
                    $delivered++;
                }
            });

        // Return labels: once posted, the return is on its way to the store.
        ReturnRequest::query()
            ->where('status', ReturnStatus::LabelIssued)
            ->whereNotNull('reverse_label_id')
            ->eachById(function (ReturnRequest $return) {
                if (collect($this->track((string) $return->reverse_label_id))->contains(fn (TrackingUpdate $update) => $update->posted)) {
                    $return->update(['status' => ReturnStatus::InTransit]);
                }
            });

        return $delivered;
    }

    /** @return list<TrackingUpdate> */
    private function track(string $reference): array
    {
        try {
            return $this->provider->track($reference);
        } catch (ShippingUnavailable $e) {
            report($e); // next run tries again

            return [];
        }
    }
}
