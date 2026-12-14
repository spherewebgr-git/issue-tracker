<?php

namespace App\Notifications;

use App\Models\Issue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IssueReturnedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Issue $issue, public string $actorName) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Επιστροφή για επανέλεγχο {$this->issue->reference}")
            ->greeting('Γεια σας,')
            ->line("Ο/Η {$this->actorName} επέστρεψε το θέμα «{$this->issue->title}» ({$this->issue->reference}) για επανέλεγχο. Δείτε το σημείωμα στη συζήτηση.")
            ->action('Προβολή θέματος', url("/issues/{$this->issue->id}"));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'issue_id' => $this->issue->id,
            'reference' => $this->issue->reference,
            'message' => "Επιστράφηκε για επανέλεγχο το θέμα {$this->issue->reference}: {$this->issue->title}",
            'url' => url("/issues/{$this->issue->id}"),
        ];
    }
}
