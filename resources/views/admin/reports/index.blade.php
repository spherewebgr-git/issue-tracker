@extends('layouts.app')
@section('title', 'Μηνιαία αναφορά')
@section('heading', 'Μηνιαία αναφορά εργασιών')
@section('actions')
    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reports.export', request()->query()) }}">Εξαγωγή CSV</a>
@endsection
@section('content')
<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small" for="month">Μήνας</label>
            <input type="month" id="month" name="month" value="{{ $month }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small" for="author_id">Developer</label>
            <select id="author_id" name="author_id" class="form-select form-select-sm">
                <option value="">Όλοι</option>
                @foreach ($developers as $d)<option value="{{ $d->id }}" @selected($filters['author_id'] == $d->id)>{{ $d->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small" for="platform_id">Πλατφόρμα</label>
            <select id="platform_id" name="platform_id" class="form-select form-select-sm">
                <option value="">Όλες</option>
                @foreach ($platforms as $p)<option value="{{ $p->id }}" @selected($filters['platform_id'] == $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small" for="category_id">Κατηγορία</label>
            <select id="category_id" name="category_id" class="form-select form-select-sm">
                <option value="">Όλες</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['category_id'] == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" type="submit">Εμφάνιση</button></div>
    </form>
</div></div>

@forelse ($groups as $group)
    <div class="card">
        <div class="card-header bg-transparent d-flex justify-content-between">
            <span class="fw-semibold">{{ $group['author']->name }}</span>
            <span>Σύνολο: <strong>{{ intdiv($group['total_minutes'], 60) }} ω {{ $group['total_minutes'] % 60 }} λ</strong></span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Ημερομηνία</th><th>Περιγραφή</th><th>Θέμα</th><th>Πλατφόρμα</th><th>Κατηγορία</th><th class="text-end">Λεπτά</th></tr></thead>
                <tbody>
                @foreach ($group['entries'] as $e)
                    <tr>
                        <td class="text-nowrap">{{ $e->work_date->format('d/m/Y') }}</td>
                        <td>{{ $e->description }}</td>
                        <td><a href="{{ route('issues.show', $e->issue) }}">{{ $e->issue->reference }}</a> · {{ $e->issue->title }}</td>
                        <td>{{ $e->issue->platform?->name }}</td>
                        <td>{{ $e->issue->category?->name ?? '—' }}</td>
                        <td class="text-end">{{ $e->minutes ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="card"><div class="card-body text-muted">Δεν υπάρχουν καταγεγραμμένες εργασίες για την επιλογή.</div></div>
@endforelse

@if ($groups->isNotEmpty())
    <div class="text-end fw-semibold">Γενικό σύνολο: {{ intdiv($grandTotal, 60) }} ω {{ $grandTotal % 60 }} λ ({{ $grandTotal }} λεπτά)</div>
@endif
@endsection
