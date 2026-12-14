@extends('layouts.app')
@section('title', 'Ομάδες')
@section('heading', 'Ομάδες')
@section('content')
<div class="row">
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <form method="POST" action="{{ route('admin.teams.store') }}">
                @csrf
                <label class="form-label" for="name">Νέα ομάδα</label>
                <input id="name" name="name" class="form-control mb-2" required maxlength="100">
                <button class="btn btn-primary w-100" type="submit">Προσθήκη</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card"><div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Ομάδα</th><th class="text-end">Μέλη</th></tr></thead>
            <tbody>
            @forelse ($teams as $t)
                <tr><td>{{ $t->name }}</td><td class="text-end">{{ $t->users_count }}</td></tr>
            @empty
                <tr><td colspan="2" class="text-muted">Δεν υπάρχουν ομάδες.</td></tr>
            @endforelse
            </tbody>
        </table></div></div>
    </div>
</div>
@endsection
