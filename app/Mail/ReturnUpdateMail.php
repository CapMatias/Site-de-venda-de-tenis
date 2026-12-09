<?php

namespace App\Mail;

use App\Models\ReturnRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Exchange/return steps (docs/05 §5.5). "Recebido" and "concluída" are sent by the admin flow (Phase 6). */
class ReturnUpdateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  'requested'|'approved'|'rejected'|'completed'  $kind */
    public function __construct(public ReturnRequest $return, public string $kind) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("emails.return.{$this->kind}", ['type' => mb_strtolower($this->return->type->label())]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.return', with: [
            'order' => $this->return->order,
            'returnsUrl' => route('returns.index'),
        ]);
    }
}
