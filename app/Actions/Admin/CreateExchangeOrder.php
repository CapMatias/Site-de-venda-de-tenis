<?php

namespace App\Actions\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Exchange received: a R$ 0 order with the sizes/colours reserved when the customer asked (docs/05 §5.5).
 * It enters as "paid" so it follows the normal picking and label flow.
 */
class CreateExchangeOrder
{
    public function __invoke(ReturnRequest $return): Order
    {
        $return->loadMissing('order', 'items.orderItem', 'items.desiredVariant.color.product', 'items.desiredVariant.color.images');
        $items = $return->items->filter(fn (ReturnItem $item) => $item->desiredVariant !== null);
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['action' => 'Esta solicitação não tem tamanho/cor para troca. Use o estorno.']);
        }

        return DB::transaction(function () use ($return, $items) {
            $original = $return->order;
            $order = Order::query()->create([
                'number' => Str::random(20),
                'user_id' => $original->user_id,
                'status' => OrderStatus::Paid,
                'shipping_address' => $original->shipping_address,
                'shipping_service' => $original->shipping_service,
                'shipping_cents' => 0,
                'shipping_days' => $original->shipping_days,
                'subtotal_cents' => 0,
                'total_cents' => 0,
            ]);
            $order->update(['number' => (string) (100000 + $order->id)]);

            foreach ($items as $item) {
                $variant = $item->desiredVariant;
                $order->items()->create([
                    'variant_id' => $variant->id,
                    'product_name' => $variant->color->product->name,
                    'color_name' => $variant->color->name,
                    'size' => $variant->size,
                    'sku' => $variant->sku,
                    'image_path' => $variant->color->images->sortBy('position')->first()?->url(),
                    'unit_cents' => 0,
                    'quantity' => $item->quantity,
                ]);
                // The reservation made at request time becomes the sale.
                DB::update('UPDATE variants SET stock = GREATEST(CAST(stock AS SIGNED) - ?, 0), reserved = GREATEST(CAST(reserved AS SIGNED) - ?, 0) WHERE id = ?', [$item->quantity, $item->quantity, $variant->id]);
                StockMovement::query()->create(['variant_id' => $variant->id, 'delta' => -$item->quantity, 'reason' => 'troca', 'order_id' => $order->id]);
            }
            $order->events()->create(['status' => 'paid', 'note' => "Pedido de troca do #{$original->number}.", 'visible_to_customer' => true]);

            return $order;
        });
    }
}
