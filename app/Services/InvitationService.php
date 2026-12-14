<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Support\Token;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public const VALID_DAYS = 7;

    public function findByToken(string $plainToken): ?Invitation
    {
        return Invitation::where('token_hash', Token::hash($plainToken))->first();
    }

    /** Creates a single open invitation for the email and emails the link after commit. */
    public function invite(string $email, string $role, array $teamIds, User $inviter): Invitation
    {
        [$plain, $hash] = Token::make();

        $invitation = DB::transaction(function () use ($email, $role, $teamIds, $hash, $inviter) {
            // Only one open invitation per email address.
            Invitation::where('email', $email)->whereNull('accepted_at')->delete();

            $invitation = Invitation::create([
                'email' => $email,
                'role' => $role,
                'token_hash' => $hash,
                'expires_at' => now()->addDays(self::VALID_DAYS),
                'invited_by_id' => $inviter->id,
            ]);
            $invitation->teams()->sync($teamIds);

            return $invitation;
        });

        $url = route('invitations.show', ['token' => $plain]);
        DB::afterCommit(fn () => Notification::route('mail', $email)
            ->notify(new InvitationNotification($url, UserRole::from($role)->label())));

        return $invitation;
    }

    /** Accepts a usable invitation once, under a row lock, and creates the account. */
    public function accept(string $plainToken, array $data): User
    {
        return DB::transaction(function () use ($plainToken, $data) {
            $invitation = Invitation::where('token_hash', Token::hash($plainToken))->lockForUpdate()->first();

            if ($invitation === null || ! $invitation->isUsable()) {
                throw ValidationException::withMessages(['name' => 'Η πρόσκληση δεν είναι πλέον έγκυρη.']);
            }

            if (User::where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['name' => 'Υπάρχει ήδη λογαριασμός με αυτό το email.']);
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $invitation->email,
                'password' => $data['password'],
                'role' => $invitation->role,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $user->teams()->attach($invitation->teams()->pluck('teams.id'));
            $invitation->update(['accepted_at' => now()]);

            return $user;
        });
    }
}
