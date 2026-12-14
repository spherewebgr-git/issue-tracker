<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Issue;
use App\Models\User;
use App\Services\IssueService;

class IssuePolicy
{
    /** Admins, the assignee, the reporter and members of the visibility team. */
    public function view(User $user, Issue $issue): bool
    {
        return $issue->canBeSeenBy($user);
    }

    /** Closed issues accept new comments only from the admin. */
    public function comment(User $user, Issue $issue): bool
    {
        return $this->view($user, $issue) && ($issue->status->isOpen() || $user->isAdmin());
    }

    /** Admin, assignee or a developer who can see the issue. */
    public function seeInternal(User $user, Issue $issue): bool
    {
        return IssueService::canSeeInternal($user, $issue);
    }

    /** Status changes: the admin, or the current assignee. */
    public function changeStatus(User $user, Issue $issue): bool
    {
        return $user->isAdmin() || ($issue->isAssignedTo($user) && $issue->status->isOpen());
    }

    public function assign(User $user, Issue $issue): bool
    {
        return $user->isAdmin();
    }

    /** Requires the per-account self-assignment permission and visibility of an open issue. */
    public function selfAssign(User $user, Issue $issue): bool
    {
        return $user->is_active
            && $user->can_self_assign
            && $issue->status->isOpen()
            && $this->view($user, $issue);
    }

    /** Any user with access may close a visible issue. */
    /** Only the admin closes an issue, after checking the fix. */
    public function close(User $user, Issue $issue): bool
    {
        return $user->isAdmin() && $issue->status->isOpen();
    }

    public function reopen(User $user, Issue $issue): bool
    {
        return $user->isAdmin();
    }

    public function updateSettings(User $user, Issue $issue): bool
    {
        return $user->isAdmin();
    }

    public function logTime(User $user, Issue $issue): bool
    {
        return $issue->isAssignedTo($user);
    }

    public function downloadAttachment(User $user, Attachment $attachment): bool
    {
        $issue = $attachment->issue;

        if (! $this->view($user, $issue)) {
            return false;
        }

        return ! $attachment->is_internal || IssueService::canSeeInternal($user, $issue);
    }
}
