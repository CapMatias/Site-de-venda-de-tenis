<?php

namespace App\Actions\AfterSales;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReturnType;
use App\Mail\ReturnUpdateMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Models\Variant;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Exchange/return from the customer area (docs/05 §5.5). Deadlines count from delivery:
 * regret 7 days (CDC art. 49), exchange 30, defect 90 (CDC art. 26). Requests inside the regret
 * window are approved automatically and get the reverse label; the rest wait in the admin.
 */
class RequestReturn
{
    public const MOTIVES = ['regret' => 'Desisti da compra', 'exchange' => 'Trocar tamanho ou cor', 'defect' => 'Defeito'];

    public function __construct(
        private Settings $settings,
        private IssueReverseLabel $issueLabel,
    ) {}

    /**
     * @param  array<int, array{quantity: int, desired_variant_id: ?int}>  $lines  keyed by order_item_id
     *
     * @throws ValidationException
     */
    public function __invoke(Order $order, string $motive, string $reason, array $lines): ReturnRequest
    {
        if ($order->status !== OrderStatus::Delivered || $order->delivered_at === null) {
            throw ValidationException::withMessages(['items' => 'Trocas e devoluções ficam disponíveis depois da entrega.']);
        }
        $days = (int) floor($order->delivered_at->diffInDays(now()));
        $limit = self::deadline($this->settings, $motive);
        if ($days > $limit) {
            throw ValidationException::withMessages(['motive' => "O prazo para este motivo é de {$limit} dias após a entrega."]);
        }
        $type = $motive === 'regret' ? ReturnType::Return : ($motive === 'exchange' ? ReturnType::Exchange : ReturnType::Return);
        if ($motive === 'defect' && collect($lines)->contains(fn (array $line) => $line['desired_variant_id'] !== null)) {
            $type = ReturnType::Exchange; // defect: the customer may ask for the same product again
        }

        $available = self::returnable($order);
        foreach ($lines as $itemId => $line) {
            if ($line['quantity'] < 1 || $line['quantity'] > ($available[$itemId] ?? 0)) {
                throw ValidationException::withMessages(['items' => 'Confira a quantidade dos itens escolhidos.']);
            }
            if ($type === ReturnType::Exchange && $line['desired_variant_id'] === null) {
                throw ValidationException::withMessages(['items' => 'Escolha o novo tamanho ou cor de cada item da troca.']);
            }
        }

        $return = DB::transaction(function () use ($order, $type, $motive, $reason, $lines) {
            $return = $order->returnRequests()->create([
                'type' => $type, 'status' => ReturnStatus::Requested, 'motive' => $motive, 'reason' => $reason,
            ]);

            foreach ($lines as $itemId => $line) {
                $desired = $type === ReturnType::Exchange ? $this->reserveExchange($order, $itemId, $line) : null;
                $return->items()->create(['order_item_id' => $itemId, 'quantity' => $line['quantity'], 'desired_variant_id' => $desired]);
            }

            return $return;
        });

        Mail::to($order->user)->queue(new ReturnUpdateMail($return, 'requested'));

        if ($days <= $this->settings->int('regret_days')) {
            ($this->issueLabel)($return);
        }

        return $return->refresh();
    }

    public static function deadline(Settings $settings, string $motive): int
    {
        return match ($motive) {
            'regret' => $settings->int('regret_days'),
            'defect' => $settings->int('defect_days'),
            default => $settings->int('exchange_days'),
        };
    }

    /**
     * Quantity still returnable per order item (minus open or finished requests).
     *
     * @return array<int, int>
     */
    public static function returnable(Order $order): array
    {
        $taken = DB::table('return_items')
            ->join('return_requests', 'return_requests.id', '=', 'return_items.return_request_id')
            ->where('return_requests.order_id', $order->id)
            ->whereNotIn('return_requests.status', [ReturnStatus::Rejected->value, ReturnStatus::Canceled->value])
            ->groupBy('return_items.order_item_id')
            ->selectRaw('return_items.order_item_id AS item_id, SUM(return_items.quantity) AS taken')
            ->pluck('taken', 'item_id');

        return $order->items->mapWithKeys(fn (OrderItem $item) => [$item->id => $item->quantity - (int) ($taken[$item->id] ?? 0)])->all();
    }

    /**
     * The new size/colour is reserved right away (same product only).
     *
     * @param  array{quantity: int, desired_variant_id: ?int}  $line
     */
    private function reserveExchange(Order $order, int $itemId, array $line): int
    {
        $item = $order->items->firstWhere('id', $itemId);
        $desired = Variant::query()->with('color')->find($line['desired_variant_id']);
        if ($desired === null || $item?->variant === null || $desired->color->product_id !== $item->variant->color->product_id) {
            throw ValidationException::withMessages(['items' => 'A troca precisa ser pelo mesmo modelo.']);
        }

        $reserved = DB::update(
            'UPDATE variants SET reserved = reserved + ? WHERE id = ? AND stock - reserved >= ?',
            [$line['quantity'], $desired->id, $line['quantity']],
        );
        if ($reserved === 0) {
            throw ValidationException::withMessages(['items' => "O tamanho {$desired->size} na cor {$desired->color->name} esgotou. Escolha outro."]);
        }

        return $desired->id;
    }
}
