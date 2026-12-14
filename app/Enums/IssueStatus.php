<?php

namespace App\Enums;

enum IssueStatus: string
{
    case New = 'new';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case AwaitingInfo = 'awaiting_info';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Νέο',
            self::Planned => 'Προς υλοποίηση',
            self::InProgress => 'Σε εξέλιξη',
            self::AwaitingInfo => 'Αναμονή πληροφοριών',
            self::AwaitingConfirmation => 'Αναμονή επιβεβαίωσης',
            self::Resolved => 'Επιλύθηκε',
            self::Closed => 'Έκλεισε',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'primary',
            self::Planned => 'info',
            self::InProgress => 'warning',
            self::AwaitingInfo => 'secondary',
            self::AwaitingConfirmation => 'info',
            self::Resolved => 'success',
            self::Closed => 'dark',
        };
    }

    /** Statuses that the assignee or admin can set directly. */
    public static function workable(): array
    {
        return [self::New, self::Planned, self::InProgress, self::AwaitingInfo, self::AwaitingConfirmation, self::Resolved];
    }

    public function isOpen(): bool
    {
        return $this !== self::Closed;
    }
}
