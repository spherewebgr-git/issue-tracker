@extends('layouts.guest')
@section('title', 'Νέος κωδικός')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="mb-3">Νέος κωδικός</h5>
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Νέος κωδικός (τουλάχιστον 10 χαρακτήρες)</label>
                        <input id="password" type="password" name="password" class="form-control" required minlength="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Επιβεβαίωση κωδικού</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Αποθήκευση</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
