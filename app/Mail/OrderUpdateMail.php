<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Transactional order e-mails (docs/05 §5.7). Subjects live in lang/pt_BR/emails.php.
 *
 * @phpstan-type Kind 'received'|'declined'|'pix_reminder'|'boleto_reminder'|'paid'|'canceled'|'shipped'|'delivered'|'review_invite'|'refunded'
 */
class OrderUpdateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  Kind  $kind */
    public function __construct(public Order $order, public string $kind) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("emails.order.{$this->kind}", ['number' => $this->order->number]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order', with: [
            'payment' => $this->order->payments()->latest('id')->first(),
            'total' => Money::format($this->order->total_cents),
            'orderUrl' => route('account.orders.show', $this->order),
            'payUrl' => route('checkout.order', $this->order),
            'reviewsUrl' => route('reviews.index'),
            'trackingUrl' => $this->order->trackingUrl(),
        ]);
    }
}
