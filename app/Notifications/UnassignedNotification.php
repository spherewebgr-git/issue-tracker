<?php

namespace App\Notifications;

use App\Models\Issue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UnassignedNotification extends Notification implements ShouldQueue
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
            ->subject("Αφαίρεση ανάθεσης {$this->issue->reference}")
            ->greeting("Γεια σας,")
            ->line("Η ανάθεση του θέματος «{$this->issue->title}» ({$this->issue->reference}) αφαιρέθηκε από εσάς από τον/την {$this->actorName}.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            "issue_id" => $this->issue->id,
            "reference" => $this->issue->reference,
            "message" => "Αφαιρέθηκε η ανάθεση του θέματος {$this->issue->reference}",
            "url" => url("/issues/{$this->issue->id}"),
        ];
    }
}
