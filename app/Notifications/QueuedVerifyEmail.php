<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.verify.subject'))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.verify.intro'))
            ->action(__('emails.verify.action'), $url)
            ->line(__('emails.verify.outro'));
    }
}
