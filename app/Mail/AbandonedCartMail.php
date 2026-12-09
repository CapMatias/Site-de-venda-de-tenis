<?php

namespace App\Mail;

use App\Models\Cart;
use App\Services\Cart\CartSummary;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/** Marketing e-mail (opt-in only), 1 h and 24 h after the cart went quiet (docs/05 §5.7). */
class AbandonedCartMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  1|2  $stage */
    public function __construct(public Cart $cart, public int $stage) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("emails.abandoned_cart.{$this->stage}"));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.abandoned-cart', with: [
            'firstName' => explode(' ', trim((string) $this->cart->user?->name))[0],
            'cart' => app(CartSummary::class)->mini($this->cart),
            'cartUrl' => route('cart.show'),
            'unsubscribeUrl' => URL::signedRoute('marketing.unsubscribe', ['user' => $this->cart->user_id]),
        ]);
    }
}
