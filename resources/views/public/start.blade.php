@extends('layouts.guest')
@section('title', 'Υποβολή αιτήματος')
@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-body p-4">
        <h5 class="mb-2">Υποβολή αιτήματος</h5>
        <p class="text-muted small mb-4">Εισάγετε το email σας. Θα λάβετε σύνδεσμο και, πατώντας τον, θα ανοίξει η φόρμα για το αίτημά σας. Δεν χρειάζεται λογαριασμός.</p>
        <form method="POST" action="{{ route('report.start') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required maxlength="255" autofocus>
            </div>
            <div class="visually-hidden" aria-hidden="true">
                <label for="website">Μην συμπληρώσετε</label>
                <input id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <button type="submit" class="btn btn-primary w-100">Αποστολή συνδέσμου</button>
        </form>
        <div class="mt-3 small">
            <a href="{{ route('guest.resend') }}">Δεν λάβατε το email ή έχετε ήδη αίτημα;</a>
        </div>
    </div>
</div>
@endsection
