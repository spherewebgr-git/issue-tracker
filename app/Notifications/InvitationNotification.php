<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $url, public string $roleLabel)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Πρόσκληση στο Εσωτερικό Issue Tracker')
            ->greeting('Γεια σας,')
            ->line("Έχετε προσκληθεί στο Εσωτερικό Issue Tracker με ρόλο: {$this->roleLabel}.")
            ->action('Δημιουργία λογαριασμού', $this->url)
            ->line('Η πρόσκληση ισχύει για 7 ημέρες και μπορεί να χρησιμοποιηθεί μία φορά.');
    }
}
