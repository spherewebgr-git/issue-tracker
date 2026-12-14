<!doctype html>
<html lang="el">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Issue Tracker') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-blue-check.png') }}">
    <link href="{{ asset('build/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('build/css/icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('build/css/app.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/toastr/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/issues.css') }}" rel="stylesheet">
</head>
<body class="auth-body-bg">
<div class="container py-4 py-md-5" style="max-width: 880px;">
    <header class="text-center mb-4">
        <a href="{{ route('home') }}" class="d-flex justify-content-center text-decoration-none text-body">@include('partials.logo', ['height' => 72])</a>
    </header>
    @include('partials.flash')
    @yield('content')
    <p class="text-center small text-muted mt-4 mb-0">Εσωτερικό Issue Tracker</p>
</div>
@unless (request()->routeIs('login', 'password.*', 'invitations.*'))
    <a href="{{ route('login') }}" class="btn btn-primary shadow rounded-pill px-4 position-fixed bottom-0 end-0 m-4">
        <i class="bx bx-log-in me-1"></i>Σύνδεση μελών
    </a>
@endunless
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('js/issues.js') }}"></script>
</body>
</html>
