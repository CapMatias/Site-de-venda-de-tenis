<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/** Contact form message to the SAC inbox; "reply" goes straight to the customer. */
class ContactMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  array{name: string, email: string, order?: string|null, message: string}  $data */
    public function __construct(public array $data) {}

    /** @param  array{name: string, email: string, order?: string|null, message: string}  $data */
    public static function deliver(array $data): void
    {
        $to = (string) config('brand.contact.email');
        if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Mail::to($to)->queue(new self($data));
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.config('brand.name')."] Contato: {$this->data['name']}",
            replyTo: [new Address($this->data['email'], $this->data['name'])],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact');
    }
}
