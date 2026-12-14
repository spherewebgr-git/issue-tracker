@extends('layouts.app')
@section('title', $issue->reference)
@section('heading', $issue->reference.' · '.$issue->title)
@section('actions')
    <a href="{{ route('issues.index') }}" class="btn btn-outline-secondary btn-sm">Πίσω στη λίστα</a>
@endsection
@section('content')
@php
    $v = $issue->lock_version;
    $isClosed = $issue->status === \App\Enums\IssueStatus::Closed;
@endphp
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                    @include('partials.status-badge', ['status' => $issue->status])
                    @include('partials.priority-badge', ['priority' => $issue->priority])
                    @if ($issue->category)<span class="badge bg-light text-dark border">{{ $issue->category->name }}</span>@endif
                    <span class="small text-muted">Ενημερώθηκε {{ $issue->updated_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}</span>
                </div>
                <p class="comment-body mb-3">{{ $issue->description }}</p>
                @if ($issue->url)
                    <p class="mb-2 small">Σύνδεσμος: <a href="{{ $issue->url }}" target="_blank" rel="noopener noreferrer">{{ $issue->url }}</a></p>
                @endif
                @if ($issue->resolution)
                    <div class="alert alert-success mb-3"><strong>Λύση:</strong> <span class="comment-body">{{ $issue->resolution }}</span></div>
                @endif
                @if ($issueAttachments->isNotEmpty())
                    <div class="small fw-semibold mb-1">Συνημμένα</div>
                    <ul class="list-unstyled mb-0">@include('partials.attachment-list', ['attachments' => $issueAttachments, 'issue' => $issue])</ul>
                @endif
            </div>
        </div>

        @if ($canChangeStatus && ! $isClosed)
            <div class="card">
                <div class="card-header bg-transparent fw-semibold">Ενημέρωση κατάστασης</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('issues.status', $issue) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $v }}">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label" for="status">Νέα κατάσταση</label>
                                <select id="status" name="status" class="form-select" required>
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s->value }}" @selected($issue->status === $s)>{{ $s->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="message">Μήνυμα (αποθηκεύεται στη συζήτηση· για «Αναμονή πληροφοριών» στέλνεται και στον αναφέροντα)</label>
                                <textarea id="message" name="message" rows="2" class="form-control">{{ old('message') }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="resolution">Λύση (για «Επιλύθηκε»)</label>
                                <textarea id="resolution" name="resolution" rows="2" class="form-control">{{ old('resolution') }}</textarea>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit">Αποθήκευση κατάστασης</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="card" id="discussion">
            <div class="card-header bg-transparent fw-semibold">Συζήτηση</div>
            <div class="card-body">
                @forelse ($comments as $comment)
                    <div class="mb-3 pb-3 border-bottom {{ $comment->is_internal ? 'comment-internal p-2 rounded' : '' }}">
                        <div class="small text-muted">
                            <strong>{{ $comment->author_name }}</strong> · {{ $comment->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}
                            @if ($comment->is_internal)<span class="badge bg-warning-subtle text-warning ms-1">Εσωτερικό σχόλιο</span>@endif
                            @if (! $comment->user_id)<span class="badge bg-light text-dark ms-1">Αναφέρων</span>@endif
                        </div>
                        <div class="comment-body">{{ $comment->body }}</div>
                        @if ($comment->attachments->isNotEmpty())
                            <ul class="list-unstyled small mt-1 mb-0">@include('partials.attachment-list', ['attachments' => $comment->attachments, 'issue' => $issue])</ul>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">Δεν υπάρχουν σχόλια.</p>
                @endforelse

                @if ($canComment)
                    <form method="POST" action="{{ route('issues.comments', $issue) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label" for="body">Νέο σχόλιο</label>
                        <textarea id="body" name="body" rows="3" class="form-control mb-2" required maxlength="10000">{{ old('body') }}</textarea>
                        <input type="file" name="attachments[]" multiple class="form-control mb-2" accept=".pdf,.png,.jpg,.jpeg,.txt">
                        @if ($canInternal)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="is_internal">
                                <label class="form-check-label" for="is_internal">Εσωτερικό σχόλιο (δεν εμφανίζεται στον αναφέροντα)</label>
                            </div>
                        @endif
                        <button class="btn btn-primary" type="submit">Αποστολή σχολίου</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($canLogTime || $timeEntries->isNotEmpty())
            <div class="card" id="worklog">
                <div class="card-header bg-transparent fw-semibold">Ημερολόγιο εργασίας</div>
                <div class="card-body">
                    @if ($timeEntries->isNotEmpty())
                        <table class="table table-sm mb-3">
                            <thead><tr><th>Ημερομηνία</th><th>Συντάκτης</th><th>Περιγραφή</th><th class="text-end">Λεπτά</th></tr></thead>
                            <tbody>
                            @foreach ($timeEntries as $e)
                                <tr>
                                    <td>{{ $e->work_date->format('d/m/Y') }}</td>
                                    <td>{{ $e->author->name }}</td>
                                    <td>{{ $e->description }}</td>
                                    <td class="text-end">{{ $e->minutes ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                    @if ($canLogTime)
                        <form method="POST" action="{{ route('issues.time', $issue) }}" class="row g-2">
                            @csrf
                            <div class="col-md-3"><input type="date" name="work_date" class="form-control" value="{{ now()->timezone('Europe/Athens')->toDateString() }}" max="{{ now()->timezone('Europe/Athens')->toDateString() }}" required></div>
                            <div class="col-md-6"><input name="description" class="form-control" placeholder="Τι κάνατε" maxlength="500" required></div>
                            <div class="col-md-2"><input type="number" name="minutes" class="form-control" placeholder="Λεπτά" min="1" max="1440"></div>
                            <div class="col-md-1"><button class="btn btn-outline-primary w-100" type="submit">+</button></div>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body issue-meta">
                <dl class="mb-0">
                    <dt>Πλατφόρμα</dt><dd>{{ $issue->platform->name }}</dd>
                    <dt>Ομάδα ορατότητας</dt><dd>{{ $issue->team?->name ?? 'Χωρίς ομάδα' }}</dd>
                    <dt>Αναφέρων</dt>
                    <dd>
                        {{ $issue->reporter?->name ?? 'Επισκέπτης' }}
                        @if (auth()->user()->isAdmin() && $issue->guest_email)<br><span class="small">{{ $issue->guest_email }}</span>@endif
                    </dd>
                    <dt>Υπεύθυνος</dt><dd>{{ $issue->assignee?->name ?? 'Χωρίς υπεύθυνο' }}</dd>
                    <dt>Δημιουργήθηκε</dt><dd>{{ $issue->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}</dd>
                </dl>
            </div>
        </div>

        @if ($canAssign || $canSelfAssign)
            <div class="card">
                <div class="card-header bg-transparent fw-semibold">Ανάθεση</div>
                <div class="card-body">
                    @if ($canAssign)
                        <form method="POST" action="{{ route('issues.assign', $issue) }}">
                            @csrf
                            <input type="hidden" name="version" value="{{ $v }}">
                            <label class="form-label" for="assignee_id">Υπεύθυνος</label>
                            <select id="assignee_id" name="assignee_id" class="form-select mb-2">
                                <option value="">— Καμία —</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}" @selected($issue->assignee_id === $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-primary" type="submit">Αποθήκευση ανάθεσης</button>
                        </form>
                    @endif
                    @if ($canSelfAssign && ! $issue->isAssignedTo(auth()->user()))
                        <form method="POST" action="{{ route('issues.self-assign', $issue) }}" class="mt-2">
                            @csrf
                            <input type="hidden" name="version" value="{{ $v }}">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Αναλαμβάνω το θέμα</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        @if ($canSettings)
            <div class="card">
                <div class="card-header bg-transparent fw-semibold">Ρυθμίσεις (διαχειριστής)</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('issues.settings', $issue) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $v }}">
                        <label class="form-label small" for="team_id">Ομάδα ορατότητας</label>
                        <select id="team_id" name="team_id" class="form-select form-select-sm mb-2">
                            <option value="">Χωρίς ομάδα</option>
                            @foreach ($teams as $t)<option value="{{ $t->id }}" @selected($issue->team_id === $t->id)>{{ $t->name }}</option>@endforeach
                        </select>
                        <label class="form-label small" for="priority">Προτεραιότητα</label>
                        <select id="priority" name="priority" class="form-select form-select-sm mb-2">
                            @foreach (\App\Enums\IssuePriority::cases() as $p)<option value="{{ $p->value }}" @selected($issue->priority === $p)>{{ $p->label() }}</option>@endforeach
                        </select>
                        <label class="form-label small" for="platform_id_s">Πλατφόρμα</label>
                        <select id="platform_id_s" name="platform_id" class="form-select form-select-sm mb-2">
                            @foreach ($platforms as $p)<option value="{{ $p->id }}" @selected($issue->platform_id === $p->id)>{{ $p->name }}</option>@endforeach
                        </select>
                        <label class="form-label small" for="category_id_s">Κατηγορία</label>
                        <select id="category_id_s" name="category_id" class="form-select form-select-sm mb-2">
                            <option value="">—</option>
                            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($issue->category_id === $c->id)>{{ $c->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-sm btn-primary" type="submit">Αποθήκευση</button>
                    </form>
                </div>
            </div>
        @endif

        @if ($canClose || $canReopen || $canSubmitForConfirmation)
            <div class="card">
                <div class="card-body">
                    @if ($canSubmitForConfirmation)
                        <form method="POST" action="{{ route('issues.status', $issue) }}">
                            @csrf
                            <input type="hidden" name="status" value="awaiting_confirmation">
                            <input type="hidden" name="version" value="{{ $v }}">
                            <label class="form-label small" for="submit_message">Σημείωμα για τον διαχειριστή (προαιρετικό)</label>
                            <textarea id="submit_message" name="message" rows="2" class="form-control mb-2"></textarea>
                            <button class="btn btn-primary w-100" type="submit">Αποστολή για επιβεβαίωση</button>
                        </form>
                    @endif
                    @if ($canClose)
                        <form method="POST" action="{{ route('issues.close', $issue) }}" onsubmit="return confirm('Να κλείσει το θέμα;');">
                            @csrf
                            <input type="hidden" name="version" value="{{ $v }}">
                            <button class="btn btn-success w-100" type="submit">Κλείσιμο (επιλύθηκε)</button>
                        </form>
                    @endif
                    @if ($canClose && $issue->status === \App\Enums\IssueStatus::AwaitingConfirmation)
                        <form method="POST" action="{{ route('issues.status', $issue) }}" class="mt-2">
                            @csrf
                            <input type="hidden" name="status" value="in_progress">
                            <input type="hidden" name="version" value="{{ $v }}">
                            <label class="form-label small" for="return_message">Σημείωμα επανελέγχου (υποχρεωτικό)</label>
                            <textarea id="return_message" name="message" rows="2" class="form-control mb-2" required></textarea>
                            <button class="btn btn-outline-warning w-100" type="submit">Επιστροφή για επανέλεγχο</button>
                        </form>
                    @endif
                    @if ($canReopen && $isClosed)
                        <form method="POST" action="{{ route('issues.reopen', $issue) }}" class="mt-2">
                            @csrf
                            <input type="hidden" name="version" value="{{ $v }}">
                            <button class="btn btn-outline-success w-100" type="submit">Επανάνοιγμα</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header bg-transparent fw-semibold">Ιστορικό</div>
            <div class="card-body small">
                <div class="fw-semibold mb-1">Κατάσταση</div>
                <ul class="mb-3 ps-3">
                    @forelse ($statusLogs as $log)
                        <li>{{ $log->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }} · {{ $log->from_status?->label() ?? 'Αρχή' }} → {{ $log->to_status->label() }} · {{ $log->actor_name }}</li>
                    @empty
                        <li class="text-muted">—</li>
                    @endforelse
                </ul>
                <div class="fw-semibold mb-1">Ανάθεση</div>
                <ul class="mb-0 ps-3">
                    @forelse ($assignmentLogs as $log)
                        <li>{{ $log->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }} · {{ $log->previousAssignee?->name ?? '—' }} → {{ $log->newAssignee?->name ?? '—' }} · {{ $log->actor_name }}</li>
                    @empty
                        <li class="text-muted">—</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
