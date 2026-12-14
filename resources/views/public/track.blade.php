@extends('layouts.guest')
@section('title', $issue->reference)
@section('content')
@php $closed = ! $issue->status->isOpen(); @endphp
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2 align-items-start">
            <div>
                <div class="small text-muted">{{ $issue->reference }} · {{ $issue->platform->name }}@if($issue->category) · {{ $issue->category->name }} @endif</div>
                <h5 class="mb-1">{{ $issue->title }}</h5>
            </div>
            @include('partials.status-badge', ['status' => $issue->status])
        </div>
        <p class="mt-3 comment-body">{{ $issue->description }}</p>
        @if ($issue->url)<p class="small mb-1">Σύνδεσμος: <a href="{{ $issue->url }}" rel="noopener noreferrer" target="_blank">{{ $issue->url }}</a></p>@endif
        @if ($issue->resolution)
            <div class="alert alert-success mt-3 mb-0"><strong>Λύση:</strong> <span class="comment-body">{{ $issue->resolution }}</span></div>
        @endif
        @if ($attachments->isNotEmpty())
            <div class="mt-3"><strong class="small">Συνημμένα</strong>
                <ul class="list-unstyled mb-0 mt-1">@include('partials.attachment-list', ['attachments' => $attachments, 'issue' => $issue, 'trackToken' => $token])</ul>
            </div>
        @endif
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-transparent fw-semibold">Απαντήσεις</div>
    <div class="card-body">
        @forelse ($comments as $comment)
            <div class="mb-3 pb-3 border-bottom">
                <div class="small text-muted">{{ $comment->author_name === $issue->guest_email ? 'Εσείς' : $comment->author_name }} · {{ $comment->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}</div>
                <div class="comment-body">{{ $comment->body }}</div>
                @if ($comment->attachments->isNotEmpty())
                    <ul class="list-unstyled small mt-1 mb-0">@include('partials.attachment-list', ['attachments' => $comment->attachments, 'issue' => $issue, 'trackToken' => $token])</ul>
                @endif
            </div>
        @empty
            <p class="text-muted mb-3">Δεν υπάρχουν απαντήσεις ακόμη.</p>
        @endforelse

        @if (! $closed)
            <form method="POST" action="{{ route('track.comment', ['reference' => $issue->reference, 'token' => $token]) }}" enctype="multipart/form-data">
                @csrf
                <label class="form-label" for="body">Η απάντησή σας</label>
                <textarea id="body" name="body" rows="4" class="form-control mb-2" required maxlength="10000">{{ old('body') }}</textarea>
                <input type="file" name="attachments[]" multiple class="form-control mb-2" accept=".pdf,.png,.jpg,.jpeg,.txt">
                <button type="submit" class="btn btn-primary">Αποστολή απάντησης</button>
            </form>
        @endif
    </div>
</div>

@if (! $closed)
    <div class="card shadow-sm mb-3 border-warning">
        <div class="card-body">
            <h6>Κλείσιμο αιτήματος</h6>
            <p class="small text-muted">Κλείστε το αίτημα μόνο αν το θέμα έχει λυθεί για εσάς. Η ενέργεια αφορά μόνο αυτό το αίτημα.</p>
            <form method="POST" action="{{ route('track.close', ['reference' => $issue->reference, 'token' => $token]) }}">
                @csrf
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="confirm" id="confirm" value="1" required>
                    <label class="form-check-label" for="confirm">Επιβεβαιώνω ότι θέλω να κλείσω το αίτημα {{ $issue->reference }}.</label>
                </div>
                <button type="submit" class="btn btn-outline-danger">Κλείσιμο αιτήματος</button>
            </form>
        </div>
    </div>
@endif

<div class="card shadow-sm">
    <div class="card-body small">
        <div class="fw-semibold mb-1">Ιστορικό κατάστασης</div>
        <ul class="mb-0">
            @foreach ($statusLogs as $log)
                <li>{{ $log->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }} · {{ $log->to_status->label() }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
