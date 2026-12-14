<?php

namespace App\Models;

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'reference', 'title', 'description', 'status', 'priority', 'platform_id', 'category_id',
    'team_id', 'assignee_id', 'reporter_id', 'guest_email', 'url', 'resolution', 'verified_at',
    'resolved_at', 'closed_at', 'lock_version',
])]
class Issue extends Model
{
    protected function casts(): array
    {
        return [
            'status' => IssueStatus::class,
            'priority' => IssuePriority::class,
            'verified_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->oldest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->oldest();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(IssueStatusLog::class)->oldest('id');
    }

    public function assignmentLogs(): HasMany
    {
        return $this->hasMany(AssignmentLog::class)->oldest('id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->orderBy('work_date')->orderBy('id');
    }

    /** Email address that receives updates for this issue. */
    public function notifyEmail(): ?string
    {
        return $this->reporter?->email ?? $this->guest_email;
    }

    public function isGuestReported(): bool
    {
        return $this->reporter_id === null;
    }

    /** Only issues whose reporter email has been confirmed appear in the queues. */
    public function scopeQueue(Builder $query): Builder
    {
        return $query->whereNotNull('verified_at');
    }

    /** Restrict to issues the user is allowed to see. Admins see everything. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $teamIds = $user->teamIds();

        return $query->where(function (Builder $q) use ($user, $teamIds) {
            $q->where('assignee_id', $user->id)
                ->orWhere('reporter_id', $user->id);

            if ($teamIds !== []) {
                $q->orWhereIn('team_id', $teamIds);
            }
        });
    }

    public function isAssignedTo(?User $user): bool
    {
        return $user !== null && $this->assignee_id === $user->id;
    }

    public function canBeSeenBy(User $user): bool
    {
        if ($user->isAdmin() || $this->assignee_id === $user->id || $this->reporter_id === $user->id) {
            return true;
        }

        return $this->team_id !== null && in_array($this->team_id, $user->teamIds(), true);
    }
}
