@extends('layouts.guest')
@section('title', 'Επαναποστολή')
@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-body p-4">
        <h5 class="mb-2">Επαναποστολή email</h5>
        <p class="text-muted small">Εισάγετε το email που δηλώσατε και τον αριθμό αναφοράς (π.χ. ISS-2026-000001). Θα στείλουμε νέο ιδιωτικό σύνδεσμο για το αίτημα.</p>
        <form method="POST" action="{{ route('guest.resend.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="reference">Αριθμός αναφοράς</label>
                <input id="reference" name="reference" value="{{ old('reference') }}" class="form-control" required maxlength="20">
            </div>
            <button type="submit" class="btn btn-primary">Αποστολή</button>
        </form>
    </div>
</div>
@endsection
