<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.reset.subject'))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.reset.intro'))
            ->action(__('emails.reset.action'), $url)
            ->line(__('emails.reset.expires', ['count' => config('auth.passwords.users.expire')]))
            ->line(__('emails.reset.outro'));
    }
}
