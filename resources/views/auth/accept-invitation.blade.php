@extends('layouts.guest')
@section('title', 'Πρόσκληση')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="mb-1">Δημιουργία λογαριασμού</h5>
                <p class="text-muted small mb-3">Email: <strong>{{ $invitation->email }}</strong> · Ρόλος: {{ $invitation->role->label() }}</p>
                <form method="POST" action="{{ route('invitations.store', ['token' => $token]) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="name">Ονοματεπώνυμο</label>
                        <input id="name" name="name" value="{{ old('name') }}" class="form-control" required maxlength="120">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Κωδικός (τουλάχιστον 10 χαρακτήρες)</label>
                        <input id="password" type="password" name="password" class="form-control" required minlength="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Επιβεβαίωση κωδικού</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Ολοκλήρωση</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
