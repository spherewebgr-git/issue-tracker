@extends('layouts.app')
@section('title', 'Χρήστες')
@section('heading', 'Χρήστες και πρόσκληση')
@section('content')
<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-transparent fw-semibold">Πρόσκληση χρήστη</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.users.invite') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small" for="role">Ρόλος</label>
                        <select id="role" name="role" class="form-select">
                            @foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <span class="form-label small d-block">Ομάδες</span>
                        @foreach ($teams as $t)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="teams[]" value="{{ $t->id }}" id="inv-team-{{ $t->id }}">
                                <label class="form-check-label" for="inv-team-{{ $t->id }}">{{ $t->name }}</label>
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Αποστολή πρόσκλησης</button>
                </form>
            </div>
        </div>

        @if ($invitations->isNotEmpty())
            <div class="card">
                <div class="card-header bg-transparent fw-semibold">Εκκρεμείς προσκλήσεις</div>
                <ul class="list-group list-group-flush">
                    @foreach ($invitations as $inv)
                        <li class="list-group-item small">
                            {{ $inv->email }} · {{ $inv->role->label() }}
                            <div class="text-muted">λήγει {{ $inv->expires_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Χρήστης</th><th>Ρόλος</th><th>Ομάδες</th><th>Αυτοανάθεση</th><th>Ενεργός</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($users as $u)
                        <form method="POST" action="{{ route('admin.users.update', $u) }}" id="user-{{ $u->id }}">@csrf @method('PUT')</form>
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $u->name }}</div>
                                <div class="small text-muted">{{ $u->email }}</div>
                            </td>
                            <td>
                                <select name="role" form="user-{{ $u->id }}" class="form-select form-select-sm">
                                    @foreach ($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach
                                </select>
                            </td>
                            <td style="min-width: 180px;">
                                @foreach ($teams as $t)
                                    <div class="form-check form-check-inline small">
                                        <input class="form-check-input" type="checkbox" name="teams[]" value="{{ $t->id }}" form="user-{{ $u->id }}" id="u{{ $u->id }}t{{ $t->id }}" @checked($u->teams->contains($t))>
                                        <label class="form-check-label" for="u{{ $u->id }}t{{ $t->id }}">{{ $t->name }}</label>
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="can_self_assign" value="1" form="user-{{ $u->id }}" id="sa{{ $u->id }}" @checked($u->can_self_assign)>
                                </div>
                            </td>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" form="user-{{ $u->id }}" id="ac{{ $u->id }}" @checked($u->is_active)>
                                </div>
                            </td>
                            <td><button class="btn btn-sm btn-outline-primary" type="submit" form="user-{{ $u->id }}">Αποθήκευση</button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
