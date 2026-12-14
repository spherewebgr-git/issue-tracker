<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to a guest who wants to report an issue: the link opens the report form for that email. */
class ReportStartNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Υποβολή αιτήματος')
            ->greeting('Γεια σας,')
            ->line('Ζητήσατε να υποβάλετε αίτημα στο Issue Tracker. Πατήστε το παρακάτω κουμπί για να συμπληρώσετε το αίτημα.')
            ->action('Συμπλήρωση αιτήματος', $this->url)
            ->line('Ο σύνδεσμος ισχύει για 24 ώρες. Αν δεν ζητήσατε εσείς αυτή την ενέργεια, αγνοήστε το μήνυμα.');
    }
}
