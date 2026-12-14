<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Services\IssueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TimeEntryController extends Controller
{
    public function __construct(private IssueService $issues)
    {
    }

    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $this->authorize('logTime', $issue);

        $data = $request->validate([
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:500'],
            'minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
        ]);

        $this->issues->addTimeEntry($issue, $request->user(), $data);

        return redirect()->route('issues.show', $issue)->withFragment('worklog')->with('status', 'Η εργασία καταγράφηκε.');
    }
}
