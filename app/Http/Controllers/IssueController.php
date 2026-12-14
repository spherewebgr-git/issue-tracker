<?php

namespace App\Http\Controllers;

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Category;
use App\Models\Issue;
use App\Models\Platform;
use App\Models\Team;
use App\Models\User;
use App\Services\IssueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function __construct(private IssueService $issues) {}

    /** Admin: shared queue. Others: "Δικά μου" and "Της ομάδας μου". */
    public function index(Request $request): View
    {
        $user = $request->user();
        $view = $user->isAdmin() ? 'all' : ($request->query('view') === 'team' ? 'team' : 'mine');

        $query = Issue::query()->queue()->with(['platform', 'team', 'assignee', 'category']);

        if (! $user->isAdmin()) {
            $query->visibleTo($user);

            if ($view === 'team') {
                $teamIds = $user->teamIds();
                $query->whereIn('team_id', $teamIds === [] ? [0] : $teamIds);
            } else {
                $query->where(fn ($q) => $q->where('reporter_id', $user->id)->orWhere('assignee_id', $user->id));
            }
        }

        if ($request->boolean('assigned')) {
            $query->where('assignee_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }
        if ($platform = $request->query('platform_id')) {
            $query->where('platform_id', $platform);
        }
        if ($team = $request->query('team_id')) {
            $query->where('team_id', $team);
        }
        if (($assignee = $request->query('assignee')) !== null && $assignee !== '') {
            $assignee === 'none' ? $query->whereNull('assignee_id') : $query->where('assignee_id', $assignee);
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('reference', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%"));
        }

        $issues = $query->latest('updated_at')->paginate(20)->withQueryString();

        return view('issues.index', [
            'issues' => $issues,
            'view' => $view,
            'filters' => $request->only(['status', 'priority', 'platform_id', 'team_id', 'assignee', 'q']),
            'platforms' => Platform::orderBy('name')->get(),
            'teams' => $user->isAdmin() ? Team::orderBy('name')->get() : $user->teams()->orderBy('name')->get(),
            'users' => $user->isAdmin() ? User::where('is_active', true)->orderBy('name')->get() : collect(),
            'statuses' => IssueStatus::cases(),
            'priorities' => IssuePriority::cases(),
        ]);
    }

    public function show(Request $request, Issue $issue): View
    {
        $user = $request->user();
        $this->authorize('view', $issue);
        abort_if($issue->verified_at === null, 404);

        $canInternal = IssueService::canSeeInternal($user, $issue);

        $comments = $issue->comments()
            ->with(['attachments', 'user'])
            ->when(! $canInternal, fn ($q) => $q->where('is_internal', false))
            ->get();

        $issueAttachments = $issue->attachments()
            ->whereNull('comment_id')
            ->when(! $canInternal, fn ($q) => $q->where('is_internal', false))
            ->get();

        $timeEntries = $issue->timeEntries()->with('author')
            ->when(! $user->isAdmin() && ! $issue->isAssignedTo($user), fn ($q) => $q->whereRaw('1 = 0'))
            ->get();

        return view('issues.show', [
            'issue' => $issue->load(['platform', 'category', 'team', 'assignee', 'reporter']),
            'comments' => $comments,
            'issueAttachments' => $issueAttachments,
            'canInternal' => $canInternal,
            'statusLogs' => $issue->statusLogs()->get(),
            'assignmentLogs' => $issue->assignmentLogs()->with(['previousAssignee', 'newAssignee'])->get(),
            'timeEntries' => $timeEntries,
            'canChangeStatus' => $user->can('changeStatus', $issue),
            'canAssign' => $user->can('assign', $issue),
            'canSelfAssign' => $user->can('selfAssign', $issue),
            'canClose' => $user->can('close', $issue),
            'canSubmitForConfirmation' => ! $user->isAdmin() && $user->can('changeStatus', $issue) && $issue->status !== IssueStatus::AwaitingConfirmation,
            'canReopen' => $user->can('reopen', $issue),
            'canSettings' => $user->can('updateSettings', $issue),
            'canLogTime' => $user->can('logTime', $issue),
            'canComment' => $user->can('comment', $issue),
            'statuses' => IssueStatus::workable(),
            'teams' => Team::orderBy('name')->get(),
            'platforms' => Platform::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function changeStatus(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('changeStatus', $issue);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn ($s) => $s->value, IssueStatus::workable()))],
            'resolution' => ['required_if:status,resolved', 'nullable', 'string', 'max:5000'],
            'message' => ['required_if:status,awaiting_info', 'nullable', 'string', 'max:5000'],
            'version' => ['required', 'integer'],
        ]);

        $this->issues->changeStatus(
            $issue,
            IssueStatus::from($data['status']),
            $request->user(),
            (int) $data['version'],
            $data['message'] ?? null,
            $data['resolution'] ?? null,
        );

        return redirect()->route('issues.show', $issue)->with('status', 'Η κατάσταση ενημερώθηκε.');
    }

    public function assign(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('assign', $issue);

        $data = $request->validate([
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'version' => ['required', 'integer'],
        ]);

        $assignee = empty($data['assignee_id']) ? null : User::find($data['assignee_id']);

        $this->issues->assign($issue, $assignee, $request->user(), (int) $data['version']);

        return redirect()->route('issues.show', $issue)->with('status', 'Η ανάθεση αποθηκεύτηκε.');
    }

    public function selfAssign(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('selfAssign', $issue);

        $data = $request->validate(['version' => ['required', 'integer']]);

        $this->issues->assign($issue, $request->user(), $request->user(), (int) $data['version']);

        return redirect()->route('issues.show', $issue)->with('status', 'Αναλάβατε το θέμα.');
    }

    public function close(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('close', $issue);

        $data = $request->validate(['version' => ['required', 'integer']]);

        $this->issues->close($issue, $request->user(), $request->user()->name, (int) $data['version']);

        return redirect()->route('issues.show', $issue)->with('status', 'Το θέμα έκλεισε.');
    }

    public function reopen(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('reopen', $issue);

        $data = $request->validate(['version' => ['required', 'integer']]);

        $this->issues->reopen($issue, $request->user(), (int) $data['version']);

        return redirect()->route('issues.show', $issue)->with('status', 'Το θέμα επανανοίχθηκε.');
    }

    public function updateSettings(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('updateSettings', $issue);

        $data = $request->validate([
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')],
            'priority' => ['required', Rule::in(array_map(fn ($p) => $p->value, IssuePriority::cases()))],
            'platform_id' => ['required', Rule::exists('platforms', 'id')],
            'category_id' => ['nullable', Rule::exists('categories', 'id')],
            'version' => ['required', 'integer'],
        ]);

        $this->issues->updateSettings($issue, $data, $request->user(), (int) $data['version']);

        return redirect()->route('issues.show', $issue)->with('status', 'Οι ρυθμίσεις αποθηκεύτηκαν.');
    }
}
