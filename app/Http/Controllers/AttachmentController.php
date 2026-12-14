<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Issue;
use App\Policies\IssuePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Request $request, Issue $issue, Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->issue_id === $issue->id, 404);
        abort_unless(app(IssuePolicy::class)->downloadAttachment($request->user(), $attachment), 403);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
