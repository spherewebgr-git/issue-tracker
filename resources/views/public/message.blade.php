@extends('layouts.guest')
@section('title', $title)
@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 560px;">
    <div class="card-body p-4 text-center">
        <h5>{{ $title }}</h5>
        <p class="text-muted mb-0">{{ $message }}</p>
    </div>
</div>
@endsection
