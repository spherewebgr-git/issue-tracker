<?php

namespace Tests\Feature;

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Enums\UserRole;
use App\Models\AssignmentLog;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Issue;
use App\Models\IssueAccessLink;
use App\Models\Platform;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\AssignedNotification;
use App\Notifications\GuestAccessNotification;
use App\Notifications\InvitationNotification;
use App\Notifications\IssueAwaitingConfirmationNotification;
use App\Notifications\IssueClosedNotification;
use App\Notifications\IssueReopenedNotification;
use App\Notifications\IssueReturnedNotification;
use App\Notifications\ReportStartNotification;
use App\Notifications\UnassignedNotification;
use App\Support\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class IssueWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Platform $platform;

    private Team $devTeam;

    private Team $sysTeam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->platform = Platform::create(['name' => 'DUA', 'is_active' => true]);
        $this->devTeam = Team::create(['name' => 'Developers']);
        $this->sysTeam = Team::create(['name' => 'Systems']);
        Storage::fake('local');
    }

    private function user(UserRole $role, array $teams = [], array $extra = []): User
    {
        $user = User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $extra));
        $user->teams()->sync(array_map(fn ($t) => $t->id, $teams));

        return $user;
    }

    private function issueFor(array $attrs = []): Issue
    {
        $issue = Issue::create(array_merge([
            'title' => 'Τίτλος',
            'description' => 'Περιγραφή',
            'platform_id' => $this->platform->id,
            'team_id' => $this->devTeam->id,
            'verified_at' => now(),
        ], $attrs));
        $issue->update(['reference' => 'ISS-2026-'.str_pad((string) $issue->id, 6, '0', STR_PAD_LEFT)]);

        return $issue->fresh();
    }

    /* 1. Invitations */

    public function test_invitation_creates_account_with_role_and_teams_and_is_single_use(): void
    {
        $admin = $this->user(UserRole::Admin);
        Notification::fake();

        $this->actingAs($admin)->post(route('admin.users.invite'), [
            'email' => 'new.dev@example.test',
            'role' => 'developer',
            'teams' => [$this->devTeam->id],
        ])->assertSessionHasNoErrors();

        Notification::assertSentOnDemand(InvitationNotification::class);

        // The plain token is only in the email; recreate it for the test with a known value.
        [$plain, $hash] = Token::make();
        Invitation::where('email', 'new.dev@example.test')->update(['token_hash' => $hash]);

        $this->post(route('invitations.store', ['token' => $plain]), [
            'name' => 'Νέος Developer',
            'password' => 'long-enough-pass',
            'password_confirmation' => 'long-enough-pass',
        ])->assertRedirect(route('issues.index'));

        $created = User::where('email', 'new.dev@example.test')->firstOrFail();
        $this->assertSame(UserRole::Developer, $created->role);
        $this->assertSame([$this->devTeam->id], $created->teamIds());

        // Reusing the link must not create or change anything.
        $this->post(route('invitations.store', ['token' => $plain]), [
            'name' => 'Άλλο',
            'password' => 'long-enough-pass',
            'password_confirmation' => 'long-enough-pass',
        ])->assertSessionHasErrors('name');
        $this->assertSame(1, User::where('email', 'new.dev@example.test')->count());
    }

    public function test_non_admin_cannot_reach_admin_pages(): void
    {
        $this->actingAs($this->user(UserRole::Developer, [$this->devTeam]))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    /* 2. Guest submission, confirmation, private link */

    public function test_guest_must_confirm_email_before_form_and_gets_queued_issue_with_private_link(): void
    {
        Notification::fake();

        $this->post(route('report.start'), ['email' => 'Citizen@Example.test'])->assertRedirect(route('home'));

        $url = null;
        Notification::assertSentOnDemand(ReportStartNotification::class, function (ReportStartNotification $notification) use (&$url) {
            $url = $notification->url;

            return true;
        });
        $this->assertNotNull($url, 'The start email must carry a signed link.');

        // The form is reachable only through the signed link for that email.
        $this->get(route('report.form', ['email' => 'citizen@example.test']))->assertForbidden();
        $this->get(str_replace('citizen%40example.test', 'other%40example.test', $url))->assertForbidden();
        $this->get($url)->assertOk()->assertSee('citizen@example.test');

        $storeUrl = URL::temporarySignedRoute('report.store', now()->addHours(24), ['email' => 'citizen@example.test']);

        // A tampered email in the submission is refused.
        $this->post(str_replace('citizen%40example.test', 'other%40example.test', $storeUrl), [
            'title' => 'Σφάλμα εξαγωγής', 'description' => 'Δεν εξάγεται το αρχείο.', 'platform_id' => $this->platform->id,
        ])->assertForbidden();

        $this->post($storeUrl, [
            'title' => 'Σφάλμα εξαγωγής',
            'description' => 'Δεν εξάγεται το αρχείο.',
            'platform_id' => $this->platform->id,
            'attachments' => [UploadedFile::fake()->create('shot.png', 100, 'image/png')],
        ])->assertRedirect(route('home'));

        $issue = Issue::where('guest_email', 'citizen@example.test')->firstOrFail();
        $this->assertNotNull($issue->verified_at, 'A confirmed guest issue enters the queue at once.');
        $this->assertNull($issue->team_id);
        $this->assertTrue(Attachment::where('issue_id', $issue->id)->exists());
        Notification::assertSentOnDemand(GuestAccessNotification::class);

        // The admin queue shows it.
        $admin = $this->user(UserRole::Admin);
        $this->actingAs($admin)->get(route('issues.index'))->assertSee('Σφάλμα εξαγωγής');

        // Private link: reproduce it with a known token.
        [$linkPlain, $linkHash] = Token::make();
        IssueAccessLink::where('issue_id', $issue->id)->update(['token_hash' => $linkHash, 'expires_at' => now()->addDays(30)]);

        $track = route('track.show', ['reference' => $issue->reference, 'token' => $linkPlain]);
        $this->get($track)->assertOk()->assertSee('Σφάλμα εξαγωγής');

        // A reply and a close action from the private link.
        $this->post(route('track.comment', ['reference' => $issue->reference, 'token' => $linkPlain]), ['body' => 'Υπάρχει και σε PDF.'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('comments', ['issue_id' => $issue->id, 'is_internal' => false, 'body' => 'Υπάρχει και σε PDF.']);

        $this->post(route('track.close', ['reference' => $issue->reference, 'token' => $linkPlain]), ['confirm' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::Closed, $issue->fresh()->status);
    }

    public function test_expired_or_foreign_private_links_give_no_access(): void
    {
        $issue = $this->issueFor(['reporter_id' => null, 'guest_email' => 'a@example.test', 'team_id' => null]);
        $other = $this->issueFor(['reporter_id' => null, 'guest_email' => 'b@example.test', 'team_id' => null]);

        [$expired, $expiredHash] = Token::make();
        IssueAccessLink::create(['issue_id' => $issue->id, 'token_hash' => $expiredHash, 'expires_at' => now()->subDay()]);

        [$valid, $validHash] = Token::make();
        IssueAccessLink::create(['issue_id' => $issue->id, 'token_hash' => $validHash, 'expires_at' => now()->addDays(30)]);

        $this->get(route('track.show', ['reference' => $issue->reference, 'token' => $expired]))->assertNotFound();
        // Valid token of issue A used with issue B's reference.
        $this->get(route('track.show', ['reference' => $other->reference, 'token' => $valid]))->assertNotFound();
        $this->get(route('track.show', ['reference' => $issue->reference, 'token' => $valid]))->assertOk();
    }

    /* 3. Visibility: "Δικά μου" and "Της ομάδας μου" */

    public function test_user_sees_only_own_and_team_issues(): void
    {
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $sysUser = $this->user(UserRole::User, [$this->sysTeam]);

        $teamIssue = $this->issueFor(['title' => 'Της ομάδας Developers', 'team_id' => $this->devTeam->id]);
        $otherIssue = $this->issueFor(['title' => 'Ομάδα Systems', 'team_id' => $this->sysTeam->id]);

        $this->actingAs($dev)->get(route('issues.index', ['view' => 'team']))
            ->assertSee('Της ομάδας Developers')->assertDontSee('Ομάδα Systems');

        $this->actingAs($dev)->get(route('issues.show', $otherIssue))->assertForbidden();
        $this->actingAs($dev)->get(route('issues.show', $teamIssue))->assertOk();

        // A user with a team but no own issues sees nothing in "mine".
        $this->actingAs($sysUser)->get(route('issues.index'))->assertDontSee('Της ομάδας Developers');
    }

    /* 4. Assignment, self-assignment and history */

    public function test_self_assignment_needs_permission_and_notifies_and_logs(): void
    {
        Notification::fake();
        $dev = $this->user(UserRole::Developer, [$this->devTeam], ['can_self_assign' => false]);
        $issue = $this->issueFor(['team_id' => $this->devTeam->id]);

        $this->actingAs($dev)->post(route('issues.self-assign', $issue), ['version' => $issue->lock_version])
            ->assertForbidden();

        $dev->update(['can_self_assign' => true]);
        $this->actingAs($dev)->post(route('issues.self-assign', $issue), ['version' => $issue->lock_version])
            ->assertSessionHasNoErrors();

        $this->assertSame($dev->id, $issue->fresh()->assignee_id);
        $this->assertDatabaseHas('assignment_logs', ['issue_id' => $issue->id, 'new_assignee_id' => $dev->id, 'actor_id' => $dev->id]);
        Notification::assertSentTo($dev, AssignedNotification::class);
    }

    public function test_reassignment_notifies_new_and_previous_assignee_and_keeps_history(): void
    {
        Notification::fake();
        $admin = $this->user(UserRole::Admin);
        $first = $this->user(UserRole::Developer, [$this->devTeam]);
        $second = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $first->id]);

        $this->actingAs($admin)->post(route('issues.assign', $issue), [
            'assignee_id' => $second->id,
            'version' => $issue->lock_version,
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($second, AssignedNotification::class);
        Notification::assertSentTo($first, UnassignedNotification::class);
        $this->assertDatabaseHas('assignment_logs', [
            'issue_id' => $issue->id,
            'previous_assignee_id' => $first->id,
            'new_assignee_id' => $second->id,
            'actor_name' => $admin->name,
        ]);
    }

    public function test_stale_version_does_not_overwrite_a_newer_assignment(): void
    {
        $admin = $this->user(UserRole::Admin);
        $a = $this->user(UserRole::Developer, [$this->devTeam]);
        $b = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor();
        $staleVersion = $issue->lock_version;

        // Someone else assigns first.
        $this->actingAs($admin)->post(route('issues.assign', $issue), ['assignee_id' => $a->id, 'version' => $staleVersion]);

        // The old form (same version) tries to assign b: must be rejected.
        $this->actingAs($admin)->post(route('issues.assign', $issue), ['assignee_id' => $b->id, 'version' => $staleVersion])
            ->assertSessionHasErrors('version');

        $this->assertSame($a->id, $issue->fresh()->assignee_id);
    }

    /* 5. Status, closing and reopening */

    public function test_assignee_sets_status_user_closes_and_only_admin_reopens(): void
    {
        Notification::fake();
        $admin = $this->user(UserRole::Admin);
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $user = $this->user(UserRole::User, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $dev->id]);

        // Visible user, not assignee: cannot change status.
        $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'in_progress', 'version' => $issue->lock_version])
            ->assertForbidden();

        $this->actingAs($dev)->post(route('issues.status', $issue), [
            'status' => 'awaiting_info',
            'message' => 'Ποια έκδοση χρησιμοποιείτε;',
            'version' => $issue->lock_version,
        ])->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::AwaitingInfo, $issue->fresh()->status);

        // A visible user cannot close, and the assignee cannot close either.
        $this->actingAs($user)->post(route('issues.close', $issue), ['version' => $issue->fresh()->lock_version])
            ->assertForbidden();

        // The assignee submits for confirmation; only the admin closes.
        $this->actingAs($dev)->post(route('issues.status', $issue), [
            'status' => 'awaiting_confirmation',
            'message' => 'Διορθώθηκε',
            'version' => $issue->fresh()->lock_version,
        ])->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::AwaitingConfirmation, $issue->fresh()->status);

        $this->actingAs($dev)->post(route('issues.close', $issue), ['version' => $issue->fresh()->lock_version])
            ->assertForbidden();
        $this->actingAs($admin)->post(route('issues.close', $issue), ['version' => $issue->fresh()->lock_version])
            ->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::Closed, $issue->fresh()->status);

        // Only the admin reopens.
        $this->actingAs($dev)->post(route('issues.reopen', $issue), ['version' => $issue->fresh()->lock_version])
            ->assertForbidden();
        $this->actingAs($admin)->post(route('issues.reopen', $issue), ['version' => $issue->fresh()->lock_version])
            ->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::Planned, $issue->fresh()->status);
        Notification::assertSentTo($dev, IssueReopenedNotification::class);

        $this->assertSame(4, $issue->fresh()->statusLogs()->count());
    }

    public function test_closing_notifies_the_admin_who_assigned_the_issue_unless_they_closed_it(): void
    {
        Notification::fake();
        $admin = $this->user(UserRole::Admin);
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $user = $this->user(UserRole::User, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $dev->id]);
        AssignmentLog::create([
            'issue_id' => $issue->id,
            'previous_assignee_id' => null,
            'new_assignee_id' => $dev->id,
            'actor_id' => $admin->id,
            'actor_name' => $admin->name,
            'created_at' => now(),
        ]);

        $otherAdmin = $this->user(UserRole::Admin);
        $this->actingAs($otherAdmin)->post(route('issues.close', $issue), ['version' => $issue->lock_version])
            ->assertSessionHasNoErrors();
        Notification::assertSentTo($admin, IssueClosedNotification::class);

        $selfClosed = $this->issueFor(['assignee_id' => $dev->id]);
        AssignmentLog::create([
            'issue_id' => $selfClosed->id,
            'previous_assignee_id' => null,
            'new_assignee_id' => $dev->id,
            'actor_id' => $admin->id,
            'actor_name' => $admin->name,
            'created_at' => now(),
        ]);
        $this->actingAs($admin)->post(route('issues.close', $selfClosed), ['version' => $selfClosed->lock_version])
            ->assertSessionHasNoErrors();
        Notification::assertSentToTimes($admin, IssueClosedNotification::class, 1);
    }

    public function test_submit_notifies_the_assigning_admin_and_return_notifies_the_assignee(): void
    {
        Notification::fake();
        $admin = $this->user(UserRole::Admin);
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $dev->id]);
        AssignmentLog::create([
            'issue_id' => $issue->id,
            'previous_assignee_id' => null,
            'new_assignee_id' => $dev->id,
            'actor_id' => $admin->id,
            'actor_name' => $admin->name,
            'created_at' => now(),
        ]);

        $this->actingAs($dev)->post(route('issues.status', $issue), [
            'status' => 'awaiting_confirmation',
            'version' => $issue->lock_version,
        ])->assertSessionHasNoErrors();
        Notification::assertSentTo($admin, IssueAwaitingConfirmationNotification::class);

        $this->actingAs($admin)->post(route('issues.status', $issue), [
            'status' => 'in_progress',
            'message' => 'Δεν λειτουργεί ακόμα στην παραγωγή',
            'version' => $issue->fresh()->lock_version,
        ])->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::InProgress, $issue->fresh()->status);
        Notification::assertSentTo($dev, IssueReturnedNotification::class);
    }

    public function test_status_message_is_saved_as_a_comment_for_any_status(): void
    {
        $admin = $this->user(UserRole::Admin);
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $dev->id]);

        $this->actingAs($dev)->post(route('issues.status', $issue), [
            'status' => 'in_progress',
            'message' => 'STATUS_MESSAGE_789',
            'version' => $issue->lock_version,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('issues.show', $issue))->assertSee('STATUS_MESSAGE_789');
    }

    public function test_developer_comment_is_visible_to_admin(): void
    {
        $admin = $this->user(UserRole::Admin);
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor();

        $this->actingAs($dev)->post(route('issues.comments', $issue), ['body' => 'DEV_MARKER_123'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('issues.show', $issue))->assertSee('DEV_MARKER_123');

        $this->actingAs($dev)->post(route('issues.comments', $issue), ['body' => 'DEV_INTERNAL_456', 'is_internal' => 1])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('issues.show', $issue))->assertSee('DEV_INTERNAL_456');
    }

    /* 6. Internal comments and attachments */

    public function test_internal_comments_and_attachments_are_hidden_from_regular_users(): void
    {
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $user = $this->user(UserRole::User, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $dev->id]);

        $this->actingAs($dev)->post(route('issues.comments', $issue), [
            'body' => 'ΕΣΩΤΕΡΙΚΟ ΣΧΟΛΙΟ',
            'is_internal' => '1',
            'attachments' => [UploadedFile::fake()->create('log.txt', 10, 'text/plain')],
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->get(route('issues.show', $issue))->assertOk()->assertDontSee('ΕΣΩΤΕΡΙΚΟ ΣΧΟΛΙΟ');

        $internal = Attachment::where('issue_id', $issue->id)->where('is_internal', true)->firstOrFail();
        $this->actingAs($user)->get(route('issues.attachment', [$issue, $internal]))->assertForbidden();
        $this->actingAs($dev)->get(route('issues.attachment', [$issue, $internal]))->assertOk();
    }

    public function test_user_cannot_post_internal_comment(): void
    {
        $user = $this->user(UserRole::User, [$this->devTeam]);
        $issue = $this->issueFor();

        $this->actingAs($user)->post(route('issues.comments', $issue), ['body' => 'x', 'is_internal' => '1'])
            ->assertForbidden();
    }

    /* 7. Monthly report, per author and per month */

    public function test_consecutive_assignees_log_time_to_their_own_months_and_csv_lists_them(): void
    {
        $admin = $this->user(UserRole::Admin);
        $first = $this->user(UserRole::Developer, [$this->devTeam]);
        $second = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor(['assignee_id' => $first->id]);

        TimeEntry::create(['issue_id' => $issue->id, 'author_id' => $first->id, 'work_date' => '2026-01-20', 'description' => 'Ανάλυση', 'minutes' => 90]);

        // Reassign to second, who logs in February.
        $this->actingAs($admin)->post(route('issues.assign', $issue), ['assignee_id' => $second->id, 'version' => $issue->lock_version]);
        $this->actingAs($second)->post(route('issues.time', $issue), [
            'work_date' => '2026-02-03', 'description' => 'Διόρθωση', 'minutes' => 45,
        ])->assertSessionHasNoErrors();

        $jan = $this->actingAs($admin)->get(route('admin.reports.index', ['month' => '2026-01']));
        $jan->assertSee('Ανάλυση')->assertDontSee('Διόρθωση');

        $csv = $this->actingAs($admin)->get(route('admin.reports.export', ['month' => '2026-02']));
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Διόρθωση', $content);
        $this->assertStringNotContainsString('Ανάλυση', $content);
        $this->assertStringContainsString($second->name, $content);
    }

    public function test_only_current_assignee_can_log_time(): void
    {
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor();

        $this->actingAs($dev)->post(route('issues.time', $issue), [
            'work_date' => now()->toDateString(), 'description' => 'Χωρίς ανάθεση',
        ])->assertForbidden();
    }

    /* Priority and platform settings (admin) */

    public function test_admin_sets_priority_and_platform_but_others_cannot(): void
    {
        $admin = $this->user(UserRole::Admin);
        $dev = $this->user(UserRole::Developer, [$this->devTeam]);
        $issue = $this->issueFor();
        $category = Category::create(['name' => 'Bug', 'is_active' => true]);

        $payload = ['priority' => IssuePriority::High->value, 'platform_id' => $this->platform->id, 'category_id' => $category->id, 'team_id' => $this->devTeam->id, 'version' => $issue->lock_version];

        $this->actingAs($dev)->post(route('issues.settings', $issue), $payload)->assertForbidden();
        $this->actingAs($admin)->post(route('issues.settings', $issue), $payload)->assertSessionHasNoErrors();
        $this->assertSame(IssuePriority::High, $issue->fresh()->priority);
    }
}
