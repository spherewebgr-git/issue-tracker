<?php

namespace App\Notifications;

use App\Models\Issue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IssueResolvedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Issue $issue) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Επίλυση του {$this->issue->reference}")
            ->greeting("Γεια σας,")
            ->line("Το αίτημα «{$this->issue->title}» ({$this->issue->reference}) σημειώθηκε ως επιλυμένο.")
            ->line("Λύση: " . ($this->issue->resolution ?: "—"))
            ->line("Αν το πρόβλημα παραμένει, μπορείτε να απαντήσετε στο αίτημα.");
    }

}
