@extends('layouts.app')
@section('title', 'Κατηγορίες')
@section('heading', 'Κατηγορίες')
@section('content')
<div class="row">
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <label class="form-label" for="name">Νέα κατηγορία</label>
                <input id="name" name="name" class="form-control mb-2" required maxlength="100">
                <button class="btn btn-primary w-100" type="submit">Προσθήκη</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
            <thead><tr><th>Κατηγορία</th><th>Κατάσταση</th><th></th></tr></thead>
            <tbody>
            @foreach ($categories as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td>@if ($c->is_active)<span class="badge bg-success-subtle text-success">Ενεργή</span>@else<span class="badge bg-secondary-subtle text-secondary">Ανενεργή</span>@endif</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.categories.toggle', $c) }}">@csrf
                            <button class="btn btn-sm btn-outline-secondary" type="submit">{{ $c->is_active ? 'Απενεργοποίηση' : 'Ενεργοποίηση' }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div></div>
    </div>
</div>
@endsection
