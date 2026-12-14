@extends('layouts.guest')
@section('title', 'Επαναφορά κωδικού')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="mb-3">Επαναφορά κωδικού</h5>
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email λογαριασμού</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Αποστολή συνδέσμου</button>
                </form>
                <div class="mt-3 small"><a href="{{ route('login') }}">Επιστροφή στη σύνδεση</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
