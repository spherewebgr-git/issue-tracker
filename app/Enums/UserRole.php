<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Developer = 'developer';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Διαχειριστής',
            self::Developer => 'Developer',
            self::User => 'Χρήστης',
        };
    }
}
