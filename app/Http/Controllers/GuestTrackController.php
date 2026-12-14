<?php

namespace App\Http\Controllers;

use App\Exceptions\RuleViolationException;
use App\Models\Attachment;
use App\Models\Issue;
use App\Models\IssueAccessLink;
use App\Services\IssueService;
use App\Support\Token;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Private link for a guest reporter. The token only opens the issue whose
 * reference is in the URL, and only while the link has not expired.
 */
class GuestTrackController extends Controller
{
    public function __construct(private IssueService $issues)
    {
    }

    public function show(string $reference, string $token): View
    {
        $link = $this->access($reference, $token);

        $issue = $link->issue;
        $comments = $issue->comments()->where('is_internal', false)->with('attachments')->get();
        $attachments = $issue->attachments()->where('is_internal', false)->whereNull('comment_id')->get();

        return view('public.track', [
            'issue' => $issue,
            'comments' => $comments,
            'attachments' => $attachments,
            'token' => $token,
            'statusLogs' => $issue->statusLogs()->get(),
        ]);
    }

    public function comment(Request $request, string $reference, string $token): RedirectResponse
    {
        $link = $this->access($reference, $token);
        $issue = $link->issue;

        if (! $issue->status->isOpen()) {
            return back()->withErrors(['body' => 'Το αίτημα είναι κλειστό και δεν δέχεται νέες απαντήσεις.']);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,png,jpg,jpeg,txt', 'max:'.config('issues.max_upload_kb')],
        ]);

        $this->issues->createComment(
            $issue,
            null,
            $issue->guest_email,
            false,
            $data['body'],
            $request->file('attachments', [])
        );

        return back()->with('status', 'Η απάντησή σας στάλθηκε.');
    }

    public function close(Request $request, string $reference, string $token): RedirectResponse
    {
        $link = $this->access($reference, $token);

        $request->validate(['confirm' => ['accepted']], [
            'confirm.accepted' => 'Επιβεβαιώστε ότι θέλετε να κλείσετε το αίτημα.',
        ]);

        try {
            $this->issues->close($link->issue, null, $link->issue->guest_email);
        } catch (RuleViolationException $e) {
            return back()->withErrors(['rule' => $e->getMessage()]);
        }

        return back()->with('status', 'Το αίτημα έκλεισε.');
    }

    public function attachment(string $reference, string $token, Attachment $attachment): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $link = $this->access($reference, $token);
        abort_unless($attachment->issue_id === $link->issue_id && ! $attachment->is_internal, 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    /** Returns the valid link or aborts with 404 (no hint whether the reference exists). */
    private function access(string $reference, string $token): IssueAccessLink
    {
        $link = IssueAccessLink::with('issue')
            ->where('token_hash', Token::hash($token))
            ->where('expires_at', '>', now())
            ->whereHas('issue', fn ($q) => $q->where('reference', $reference)->whereNotNull('verified_at')->whereNull('reporter_id')->whereNotNull('guest_email'))
            ->first();

        abort_if($link === null, 404);

        $link->update(['last_used_at' => now()]);

        return $link;
    }
}
