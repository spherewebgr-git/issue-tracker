<?php

namespace App\Notifications;

use App\Models\Issue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IssueInfoRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Issue $issue, public string $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Ζητούνται πληροφορίες για το {$this->issue->reference}")
            ->greeting("Γεια σας,")
            ->line("Για το αίτημα «{$this->issue->title}» ({$this->issue->reference}) χρειαζόμαστε επιπλέον πληροφορίες:")
            ->line($this->message !== "" ? $this->message : "Παρακαλούμε δείτε το αίτημα για λεπτομέρειες.")
            ->line("Απαντήστε από τον ιδιωτικό σύνδεσμο που λάβατε ή από τον λογαριασμό σας.");
    }

}
