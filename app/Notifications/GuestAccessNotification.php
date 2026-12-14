<?php

namespace App\Notifications;

use App\Models\Issue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestAccessNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Issue $issue, public string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Το αίτημά σας {$this->issue->reference} καταχωρίστηκε")
            ->greeting("Γεια σας,")
            ->line("Το αίτημά σας «{$this->issue->title}» ({$this->issue->reference}) επιβεβαιώθηκε και βρίσκεται στην ουρά.")
            ->line("Από τον παρακάτω ιδιωτικό σύνδεσμο μπορείτε να δείτε την πορεία, να απαντήσετε ή να κλείσετε μόνο αυτό το αίτημα.")
            ->action("Προβολή αιτήματος", $this->url)
            ->line("Ο σύνδεσμος ισχύει για 30 ημέρες. Μην τον μοιράζεστε με άλλους.");
    }

}
