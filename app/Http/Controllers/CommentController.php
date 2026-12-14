<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Services\IssueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(private IssueService $issues)
    {
    }

    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('comment', $issue);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,png,jpg,jpeg,txt', 'max:'.config('issues.max_upload_kb')],
        ]);

        $user = $request->user();
        $internal = (bool) ($data['is_internal'] ?? false);

        if ($internal && ! IssueService::canSeeInternal($user, $issue)) {
            abort(403);
        }

        $this->issues->createComment(
            $issue,
            $user->id,
            $user->name,
            $internal,
            $data['body'],
            $request->file('attachments', []),
            $user,
        );

        return redirect()->route('issues.show', $issue)->withFragment('discussion')->with('status', 'Το σχόλιο αποθηκεύτηκε.');
    }
}
