<!doctype html>
<html lang="el" data-bs-theme="light">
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
<body data-sidebar="dark">
<div id="layout-wrapper">
    <header id="page-topbar">
        <div class="navbar-header">
            <div class="d-flex">
                <div class="navbar-brand-box">
                    <a href="{{ route('issues.index') }}" class="logo text-decoration-none d-flex align-items-center h-100">
                        <span class="logo-lg">@include('partials.logo', ['height' => 40, 'variant' => 'light'])</span>
                        <span class="logo-sm">@include('partials.logo', ['height' => 40, 'variant' => 'icon'])</span>
                    </a>
                </div>
                <button type="button" class="btn btn-sm px-3 font-size-16 header-item" id="vertical-menu-btn" aria-label="Μενού">
                    <i class="fa fa-fw fa-bars"></i>
                </button>
            </div>
            <div class="d-flex align-items-center">
                @auth
                    <a href="{{ route('notifications.index') }}" class="btn header-item position-relative d-inline-flex align-items-center justify-content-center" title="Ειδοποιήσεις">
                        <span class="position-relative d-inline-block">
                            <i class="bx bx-bell font-size-20"></i>
                            @if(($unreadCount = auth()->user()->unreadNotifications()->count()) > 0)
                                <span class="badge bg-danger rounded-pill position-absolute top-50 start-100 translate-middle">{{ $unreadCount }}</span>
                            @endif
                        </span>
                    </a>
                    <span class="d-none d-md-inline me-3 small text-muted">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Αποσύνδεση</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    @auth
    <div class="vertical-menu">
        <div data-simplebar class="h-100">
            <div id="sidebar-menu">
                <ul class="metismenu list-unstyled" id="side-menu">
                    <li class="menu-title">Θέματα</li>
                    <li><a href="{{ route('issues.index') }}" title="Όλα / Δικά μου" class="{{ request()->routeIs('issues.index') && !request('view') ? 'active' : '' }}"><i class="bx bx-list-ul"></i> <span>Όλα / Δικά μου</span></a></li>
                    @if(! auth()->user()->isAdmin())
                        <li><a href="{{ route('issues.index', ['view' => 'team']) }}" title="Της ομάδας μου"><i class="bx bx-group"></i> <span>Της ομάδας μου</span></a></li>
                        <li><a href="{{ route('issues.index', ['assigned' => 1]) }}" title="Αναθέσεις μου"><i class="bx bx-task"></i> <span>Αναθέσεις μου</span></a></li>
                    @endif
                    <li><a href="{{ route('report.create') }}" title="Νέο αίτημα"><i class="bx bx-plus-circle"></i> <span>Νέο αίτημα</span></a></li>
                    <li><a href="{{ route('notifications.index') }}" title="Ειδοποιήσεις"><i class="bx bx-bell"></i> <span>Ειδοποιήσεις</span></a></li>

                    @if(auth()->user()->isAdmin())
                        <li class="menu-title">Διαχείριση</li>
                        <li><a href="{{ route('admin.users.index') }}" title="Χρήστες"><i class="bx bx-user"></i> <span>Χρήστες</span></a></li>
                        <li><a href="{{ route('admin.teams.index') }}" title="Ομάδες"><i class="bx bx-group"></i> <span>Ομάδες</span></a></li>
                        <li><a href="{{ route('admin.platforms.index') }}" title="Πλατφόρμες"><i class="bx bx-server"></i> <span>Πλατφόρμες</span></a></li>
                        <li><a href="{{ route('admin.categories.index') }}" title="Κατηγορίες"><i class="bx bx-purchase-tag"></i> <span>Κατηγορίες</span></a></li>
                        <li><a href="{{ route('admin.reports.index') }}" title="Μηνιαία αναφορά"><i class="bx bx-bar-chart-alt-2"></i> <span>Μηνιαία αναφορά</span></a></li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
    @endauth

    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <div class="page-title-box d-flex align-items-center justify-content-between">
                    <h4 class="mb-0">@yield('heading', '')</h4>
                    <div>@yield('actions')</div>
                </div>

                @include('partials.flash')

                @yield('content')
            </div>
        </div>
        <footer class="footer">
            <div class="container-fluid">
                <div class="row"><div class="col-12 text-center small text-muted">Εσωτερικό Issue Tracker</div></div>
            </div>
        </footer>
    </div>
</div>
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('js/issues.js') }}"></script>
@stack('scripts')
</body>
</html>
