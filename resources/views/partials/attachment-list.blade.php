@foreach ($attachments as $file)
    <li class="mb-1">
        @if (isset($trackToken))
            <a href="{{ route('track.attachment', ['reference' => $issue->reference, 'token' => $trackToken, 'attachment' => $file->id]) }}">
                <i class="bx bx-paperclip"></i> {{ $file->original_name }}
            </a>
        @else
            <a href="{{ route('issues.attachment', ['issue' => $issue, 'attachment' => $file]) }}">
                <i class="bx bx-paperclip"></i> {{ $file->original_name }}
            </a>
        @endif
        <span class="small text-muted">({{ number_format($file->size / 1024, 0) }} KB)</span>
        @if ($file->is_internal)<span class="badge bg-warning-subtle text-warning">Εσωτερικό</span>@endif
    </li>
@endforeach
