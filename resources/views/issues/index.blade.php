@extends('layouts.app')
@section('title', 'Θέματα')
@section('heading')
    @if (auth()->user()->isAdmin()) Όλα τα θέματα
    @elseif ($view === 'team') Της ομάδας μου
    @else Δικά μου
    @endif
@endsection
@section('actions')
    <a href="{{ route('report.create') }}" class="btn btn-primary btn-sm"><i class="bx bx-plus"></i> Νέο αίτημα</a>
@endsection
@section('content')
<div class="card">
    <div class="card-body">
        @if (! auth()->user()->isAdmin())
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item"><a class="nav-link {{ $view === 'mine' ? 'active' : '' }}" href="{{ route('issues.index') }}">Δικά μου</a></li>
                <li class="nav-item"><a class="nav-link {{ $view === 'team' ? 'active' : '' }}" href="{{ route('issues.index', ['view' => 'team']) }}">Της ομάδας μου</a></li>
            </ul>
        @endif

        <form method="GET" action="{{ route('issues.index') }}" class="issue-filters mb-3">
            @if ($view === 'team') <input type="hidden" name="view" value="team"> @endif
            <div class="filter-field filter-field-wide">
                <label class="form-label small mb-1" for="q">Αναζήτηση (αριθμός ή τίτλος)</label>
                <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="filter-field">
                <label class="form-label small mb-1" for="status">Κατάσταση</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">Όλες</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label class="form-label small mb-1" for="priority">Προτεραιότητα</label>
                <select id="priority" name="priority" class="form-select form-select-sm">
                    <option value="">Όλες</option>
                    @foreach ($priorities as $p)
                        <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label class="form-label small mb-1" for="platform_id">Πλατφόρμα</label>
                <select id="platform_id" name="platform_id" class="form-select form-select-sm">
                    <option value="">Όλες</option>
                    @foreach ($platforms as $p)
                        <option value="{{ $p->id }}" @selected(($filters['platform_id'] ?? '') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label class="form-label small mb-1" for="team_id">Ομάδα</label>
                <select id="team_id" name="team_id" class="form-select form-select-sm">
                    <option value="">Όλες</option>
                    @foreach ($teams as $t)
                        <option value="{{ $t->id }}" @selected(($filters['team_id'] ?? '') == $t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            @if (auth()->user()->isAdmin())
                <div class="filter-field">
                    <label class="form-label small mb-1" for="assignee">Υπεύθυνος</label>
                    <select id="assignee" name="assignee" class="form-select form-select-sm">
                        <option value="">Όλοι</option>
                        <option value="none" @selected(($filters['assignee'] ?? '') === 'none')>Χωρίς υπεύθυνο</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(($filters['assignee'] ?? '') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="filter-field form-check mb-1">
                    <input class="form-check-input" type="checkbox" name="assigned" value="1" id="assigned" @checked(request()->boolean('assigned'))>
                    <label class="form-check-label small" for="assigned">Μόνο οι αναθέσεις μου</label>
                </div>
            @endif
            <div class="filter-button">
                <button class="btn btn-sm btn-primary w-100" type="submit">Εφαρμογή</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Αναφορά</th>
                    <th>Τίτλος</th>
                    <th>Κατάσταση</th>
                    <th>Προτεραιότητα</th>
                    <th>Πλατφόρμα</th>
                    <th>Ομάδα</th>
                    <th>Υπεύθυνος</th>
                    <th>Ενημερώθηκε</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($issues as $issue)
                    <tr>
                        <td class="text-nowrap"><a href="{{ route('issues.show', $issue) }}">{{ $issue->reference }}</a></td>
                        <td>{{ $issue->title }}</td>
                        <td>@include('partials.status-badge', ['status' => $issue->status])</td>
                        <td>@include('partials.priority-badge', ['priority' => $issue->priority])</td>
                        <td>{{ $issue->platform->name }}</td>
                        <td>{{ $issue->team?->name ?? '—' }}</td>
                        <td>{{ $issue->assignee?->name ?? '—' }}</td>
                        <td class="small text-muted">{{ $issue->updated_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Δεν υπάρχουν θέματα.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $issues->links() }}</div>
    </div>
</div>
@endsection
