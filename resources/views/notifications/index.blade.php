@extends('layouts.app')
@section('title', 'Ειδοποιήσεις')
@section('heading', 'Ειδοποιήσεις')
@section('actions')
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-sm btn-outline-primary">Σημείωση όλων ως διαβασμένων</button></form>
    @endif
@endsection
@section('content')
<div class="card">
    <div class="list-group list-group-flush">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.read', $n->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between {{ $n->read_at ? '' : 'fw-semibold' }}">
                <span>{{ $n->data['message'] ?? 'Ειδοποίηση' }}</span>
                <span class="small text-muted ms-3 text-nowrap">{{ $n->created_at->timezone('Europe/Athens')->format('d/m/Y H:i') }}</span>
            </a>
        @empty
            <div class="list-group-item text-muted">Δεν υπάρχουν ειδοποιήσεις.</div>
        @endforelse
    </div>
    <div class="card-body">{{ $notifications->links() }}</div>
</div>
@endsection
