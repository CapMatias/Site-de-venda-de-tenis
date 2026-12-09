<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeamInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  string|null  $passwordUrl  set when the person still needs to create a password */
    public function __construct(public string $role, public ?string $passwordUrl) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Convite para o painel da '.config('app.name'))
            ->greeting('Olá!')
            ->line("Você foi adicionado à equipe da loja com o perfil {$this->role}.")
            ->line('No primeiro acesso ao painel você vai configurar a verificação em duas etapas com um app autenticador (Google Authenticator, Authy ou similar).');

        return $this->passwordUrl !== null
            ? $mail->action('Criar minha senha', $this->passwordUrl)->line('O link vale por '.config('auth.passwords.users.expire').' minutos.')
            : $mail->action('Abrir o painel', route('admin.dashboard'));
    }
}
