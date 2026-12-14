<?php

namespace App\Services;

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Enums\UserRole;
use App\Exceptions\RuleViolationException;
use App\Exceptions\StaleIssueException;
use App\Models\AssignmentLog;
use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Issue;
use App\Models\IssueAccessLink;
use App\Models\IssueStatusLog;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\AssignedNotification;
use App\Notifications\GuestAccessNotification;
use App\Notifications\IssueAwaitingConfirmationNotification;
use App\Notifications\IssueClosedNotification;
use App\Notifications\IssueInfoRequestedNotification;
use App\Notifications\IssueReopenedNotification;
use App\Notifications\IssueResolvedNotification;
use App\Notifications\IssueReturnedNotification;
use App\Notifications\UnassignedNotification;
use App\Support\Token;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IssueService
{
    public const REPORT_LINK_HOURS = 24;

    public const ACCESS_LINK_DAYS = 30;

    /* ------------------------------------------------------------------ */
    /* Creation */
    /* ------------------------------------------------------------------ */

    /** Logged-in reporter: visible immediately. */
    public function createFromReporter(User $reporter, array $data, array $files = []): Issue
    {
        return DB::transaction(function () use ($reporter, $data, $files) {
            $issue = Issue::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'platform_id' => $data['platform_id'],
                'category_id' => $data['category_id'] ?? null,
                'url' => $data['url'] ?? null,
                'team_id' => $data['team_id'] ?? null,
                'reporter_id' => $reporter->id,
                'verified_at' => now(),
            ]);

            $this->assignReference($issue);
            $this->storeAttachments($issue, $files, null, $reporter, false);

            return $issue;
        });
    }

    /**
     * Guest submission. The email was confirmed beforehand through the signed report link,
     * so the issue enters the queue at once and the private link is sent to the guest.
     */
    public function createFromGuest(string $email, array $data, array $files = []): Issue
    {
        $issue = DB::transaction(function () use ($email, $data, $files) {
            $issue = Issue::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'platform_id' => $data['platform_id'],
                'category_id' => $data['category_id'] ?? null,
                'url' => $data['url'] ?? null,
                'guest_email' => $email,
                'team_id' => null,
                'verified_at' => now(),
            ]);

            $this->assignReference($issue);
            $this->storeAttachments($issue, $files, null, null, false);

            return $issue;
        });

        $this->issueNewAccessLink($issue);

        return $issue;
    }

    /** Replaces older private links and emails a new one to the guest. */
    public function issueNewAccessLink(Issue $issue): void
    {
        [$plain, $hash] = Token::make();

        DB::transaction(function () use ($issue, $hash) {
            IssueAccessLink::where('issue_id', $issue->id)->delete();
            IssueAccessLink::create([
                'issue_id' => $issue->id,
                'token_hash' => $hash,
                'expires_at' => now()->addDays(self::ACCESS_LINK_DAYS),
            ]);
        });

        $url = route('track.show', ['reference' => $issue->reference, 'token' => $plain]);
        DB::afterCommit(fn () => Notification::route('mail', $issue->guest_email)
            ->notify(new GuestAccessNotification($issue, $url)));
    }

    /* ------------------------------------------------------------------ */
    /* Status, assignment and admin fields */
    /* ------------------------------------------------------------------ */

    public function changeStatus(Issue $issue, IssueStatus $to, User $actor, int $version, ?string $message = null, ?string $resolution = null): Issue
    {
        if (! in_array($to, IssueStatus::workable(), true)) {
            throw new RuleViolationException('Η κατάσταση δεν μπορεί να οριστεί απευθείας. Για κλείσιμο ή επανάνοιγμα χρησιμοποιήστε τις σχετικές ενέργειες.');
        }

        $updated = DB::transaction(function () use ($issue, $to, $actor, $version, $message, $resolution) {
            $issue = $this->lock($issue, $version);

            if (! $actor->isAdmin() && ! $issue->isAssignedTo($actor)) {
                throw new AuthorizationException('Μόνο ο υπεύθυνος ή ο διαχειριστής αλλάζει την κατάσταση.');
            }

            if ($issue->status === IssueStatus::Closed) {
                throw new RuleViolationException('Το θέμα είναι κλειστό. Μόνο ο διαχειριστής μπορεί να το επανανοίξει.');
            }

            $from = $issue->status;
            $data = ['status' => $to, 'lock_version' => $issue->lock_version + 1];

            if ($to === IssueStatus::Resolved) {
                $data['resolution'] = $resolution;
                $data['resolved_at'] = now();
            }

            $issue->update($data);
            $this->logStatus($issue, $from, $to, $actor->id, $actor->name);

            if ($message !== null && $message !== '') {
                $this->createComment($issue, $actor->id, $actor->name, false, $message);
            }

            if (in_array($to, [IssueStatus::AwaitingInfo, IssueStatus::Resolved], true) && $issue->notifyEmail()) {
                $email = $issue->notifyEmail();
                $notification = $to === IssueStatus::Resolved
                    ? new IssueResolvedNotification($issue)
                    : new IssueInfoRequestedNotification($issue, $message ?? '');
                DB::afterCommit(fn () => Notification::route('mail', $email)->notify($notification));
            }

            if ($to === IssueStatus::AwaitingConfirmation) {
                $assigner = $this->assignerOf($issue);
                if ($assigner !== null && $assigner->id !== $actor->id) {
                    DB::afterCommit(fn () => $assigner->notify(new IssueAwaitingConfirmationNotification($issue, $actor->name)));
                }
            }

            if ($from === IssueStatus::AwaitingConfirmation && $to === IssueStatus::InProgress) {
                $assignee = $issue->assignee;
                if ($assignee !== null && $assignee->id !== $actor->id) {
                    DB::afterCommit(fn () => $assignee->notify(new IssueReturnedNotification($issue, $actor->name)));
                }
            }

            return $issue;
        });

        return $updated;
    }

    /** Close an open issue. $actor is null for a guest acting through the private link. */
    public function close(Issue $issue, ?User $actor, string $actorName, ?int $version = null): Issue
    {
        return DB::transaction(function () use ($issue, $actor, $actorName, $version) {
            $issue = $version === null ? Issue::lockForUpdate()->findOrFail($issue->id) : $this->lock($issue, $version);

            if (! $issue->status->isOpen()) {
                throw new RuleViolationException('Το θέμα είναι ήδη κλειστό.');
            }

            $from = $issue->status;
            $issue->update([
                'status' => IssueStatus::Closed,
                'closed_at' => now(),
                'lock_version' => $issue->lock_version + 1,
            ]);
            $this->logStatus($issue, $from, IssueStatus::Closed, $actor?->id, $actorName);

            $assigner = $this->assignerOf($issue);
            if ($assigner !== null && $assigner->id !== $actor?->id) {
                DB::afterCommit(fn () => $assigner->notify(new IssueClosedNotification($issue, $actorName)));
            }

            return $issue;
        });
    }

    /** The user who made the current assignee's assignment, from the latest assignment log entry. */
    private function assignerOf(Issue $issue): ?User
    {
        if ($issue->assignee_id === null) {
            return null;
        }

        $log = AssignmentLog::where('issue_id', $issue->id)
            ->where('new_assignee_id', $issue->assignee_id)
            ->latest('created_at')
            ->latest('id')
            ->first();

        return $log?->actor_id ? User::find($log->actor_id) : null;
    }

    /** Admin only: reopens a closed issue. */
    public function reopen(Issue $issue, User $admin, int $version): Issue
    {
        return DB::transaction(function () use ($issue, $admin, $version) {
            $issue = $this->lock($issue, $version);

            if (! $admin->isAdmin()) {
                throw new AuthorizationException;
            }
            if ($issue->status !== IssueStatus::Closed) {
                throw new RuleViolationException('Μόνο κλειστό θέμα μπορεί να επανανοιχθεί.');
            }

            $to = $issue->assignee_id ? IssueStatus::Planned : IssueStatus::New;
            $issue->update([
                'status' => $to,
                'closed_at' => null,
                'lock_version' => $issue->lock_version + 1,
            ]);
            $this->logStatus($issue, IssueStatus::Closed, $to, $admin->id, $admin->name);

            $assignee = $issue->assignee;
            if ($assignee !== null && $assignee->id !== $admin->id) {
                DB::afterCommit(fn () => $assignee->notify(new IssueReopenedNotification($issue, $admin->name)));
            }

            return $issue;
        });
    }

    /**
     * Assign, reassign or self-assign. $assignee null removes the assignee.
     * Authorisation is checked by the controller through the policy.
     */
    public function assign(Issue $issue, ?User $assignee, User $actor, int $version): Issue
    {
        if ($assignee !== null && ! $assignee->is_active) {
            throw new RuleViolationException('Ο χρήστης δεν είναι ενεργός.');
        }

        return DB::transaction(function () use ($issue, $assignee, $actor, $version) {
            $issue = $this->lock($issue, $version);
            $previous = $issue->assignee_id ? User::find($issue->assignee_id) : null;
            $newId = $assignee?->id;

            if ($previous?->id === $newId) {
                return $issue;
            }

            $issue->update([
                'assignee_id' => $newId,
                'lock_version' => $issue->lock_version + 1,
            ]);

            AssignmentLog::create([
                'issue_id' => $issue->id,
                'previous_assignee_id' => $previous?->id,
                'new_assignee_id' => $newId,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'created_at' => now(),
            ]);

            if ($assignee !== null) {
                DB::afterCommit(fn () => $assignee->notify(new AssignedNotification($issue, $actor->name)));
            }
            if ($previous !== null && $previous->id !== $newId) {
                DB::afterCommit(fn () => $previous->notify(new UnassignedNotification($issue, $actor->name)));
            }

            return $issue;
        });
    }

    /** Admin only: change team, priority, platform or category. */
    public function updateSettings(Issue $issue, array $data, User $admin, int $version): Issue
    {
        return DB::transaction(function () use ($issue, $data, $admin, $version) {
            $issue = $this->lock($issue, $version);

            if (! $admin->isAdmin()) {
                throw new AuthorizationException;
            }

            $issue->update([
                'team_id' => $data['team_id'] ?? null,
                'priority' => IssuePriority::from($data['priority']),
                'platform_id' => $data['platform_id'],
                'category_id' => $data['category_id'] ?? null,
                'lock_version' => $issue->lock_version + 1,
            ]);

            return $issue;
        });
    }

    /* ------------------------------------------------------------------ */
    /* Comments, attachments, time entries */
    /* ------------------------------------------------------------------ */

    public function createComment(Issue $issue, ?int $userId, string $authorName, bool $internal, string $body, array $files = [], ?User $uploader = null): Comment
    {
        return DB::transaction(function () use ($issue, $userId, $authorName, $internal, $body, $files, $uploader) {
            $comment = Comment::create([
                'issue_id' => $issue->id,
                'user_id' => $userId,
                'author_name' => $authorName,
                'is_internal' => $internal,
                'body' => $body,
            ]);

            $this->storeAttachments($issue, $files, $comment, $uploader, $internal);

            return $comment;
        });
    }

    public function addTimeEntry(Issue $issue, User $author, array $data): TimeEntry
    {
        if (! $issue->isAssignedTo($author)) {
            throw new AuthorizationException('Μόνο ο τρέχων υπεύθυνος καταγράφει εργασία.');
        }

        return TimeEntry::create([
            'issue_id' => $issue->id,
            'author_id' => $author->id,
            'work_date' => $data['work_date'],
            'description' => $data['description'],
            'minutes' => $data['minutes'] ?? null,
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Helpers */
    /* ------------------------------------------------------------------ */

    /** Locks the row and rejects the change when the form was based on an older version. */
    private function lock(Issue $issue, int $version): Issue
    {
        $fresh = Issue::query()->lockForUpdate()->findOrFail($issue->id);

        if ($fresh->lock_version !== $version) {
            throw new StaleIssueException;
        }

        return $fresh;
    }

    private function assignReference(Issue $issue): void
    {
        $issue->update(['reference' => sprintf('ISS-%s-%06d', now()->format('Y'), $issue->id)]);
    }

    private function logStatus(Issue $issue, IssueStatus $from, IssueStatus $to, ?int $actorId, string $actorName): void
    {
        IssueStatusLog::create([
            'issue_id' => $issue->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'created_at' => now(),
        ]);
    }

    /** @param  UploadedFile[]  $files */
    public function storeAttachments(Issue $issue, array $files, ?Comment $comment, ?User $uploader, bool $internal): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $path = Storage::disk('local')->putFileAs(
                "attachments/{$issue->id}",
                $file,
                Str::uuid().'.'.$ext
            );

            Attachment::create([
                'issue_id' => $issue->id,
                'comment_id' => $comment?->id,
                'uploaded_by_id' => $uploader?->id,
                'is_internal' => $internal,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    /** Whether this user may read internal comments and attachments of the issue. */
    public static function canSeeInternal(User $user, Issue $issue): bool
    {
        if ($user->isAdmin() || $issue->isAssignedTo($user)) {
            return true;
        }

        return $user->role === UserRole::Developer && $issue->canBeSeenBy($user);
    }
}
