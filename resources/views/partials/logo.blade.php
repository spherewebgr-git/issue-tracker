@php
    $logos = [
        'wordmark' => ['images/IssueTracker-logo.png', 3],
        'light' => ['images/light-logo.png', 3],
        'icon' => ['images/logo-mini-dark.png', 1],
    ];
    [$logoPath, $logoRatio] = $logos[$variant ?? 'wordmark'];
@endphp
<img src="{{ asset($logoPath) }}" alt="Issue Tracker" height="{{ $height }}" width="{{ (int) round($height * $logoRatio) }}" class="d-block">
