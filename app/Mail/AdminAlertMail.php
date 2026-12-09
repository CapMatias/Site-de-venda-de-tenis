<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/** Internal alerts to the shop (docs/05 §5.7): paid orders, chargeback, low stock, webhook failures. */
class AdminAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  list<string>  $lines */
    public function __construct(public string $title, public array $lines) {}

    /** @param  list<string>  $lines */
    public static function notify(string $title, array $lines): void
    {
        $to = (string) config('store.alerts_email');
        if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Mail::to($to)->queue(new self($title, $lines));
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '['.config('brand.name')."] {$this->title}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.admin-alert');
    }
}
