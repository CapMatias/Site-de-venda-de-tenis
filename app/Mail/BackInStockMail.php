<?php

namespace App\Mail;

use App\Models\StockAlert;
use App\Services\Catalog\ProductPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "Avise-me quando chegar" (docs/03 §3.10). */
class BackInStockMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public StockAlert $alert) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('emails.back_in_stock', ['product' => $this->alert->variant->color->product->name]));
    }

    public function content(): Content
    {
        $color = $this->alert->variant->color;

        return new Content(markdown: 'mail.back-in-stock', with: [
            'product' => $color->product->name,
            'color' => $color->name,
            'size' => $this->alert->variant->size,
            'url' => url(app(ProductPresenter::class)->url($color->product, $color)),
        ]);
    }
}
