@extends('layouts.guest')
@section('title', 'Σύνδεση')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="mb-3">Σύνδεση</h5>
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Κωδικός</label>
                        <input id="password" type="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label" for="remember">Να με θυμάσαι</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Είσοδος</button>
                </form>
                <div class="d-flex justify-content-between mt-3 small">
                    <a href="{{ route('password.request') }}">Ξέχασα τον κωδικό</a>
                    <a href="{{ route('home') }}">Υποβολή αιτήματος χωρίς λογαριασμό</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
