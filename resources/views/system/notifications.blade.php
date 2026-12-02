@extends(auth()->user()->isCustomer() ? 'layouts.portal' : 'layouts.app')

@section('title', 'Notifications - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Notifications' => null]" />

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Notifications</h4>
    <form action="{{ route('notifications.readAll') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-sm">Mark All as Read</button>
    </form>
</div>

<div class="saas-card">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notif)
            <div class="list-group-item p-3 d-flex justify-content-between align-items-start gap-3 {{ $notif->read_at ? '' : 'bg-light' }}">
                <div>
                    <div class="fw-bold small">{{ $notif->title }} @if(!$notif->read_at)<span class="badge bg-primary ms-1">New</span>@endif</div>
                    <div class="text-muted small">{{ $notif->message }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $notif->created_at->diffForHumans() }}</div>
                </div>
                <form action="{{ route('notifications.read', $notif) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm border">{{ $notif->link ? 'Open' : 'Mark Read' }}</button>
                </form>
            </div>
        @empty
            <x-empty-state title="You have no notifications" />
        @endforelse
    </div>
    <div class="px-3 pb-3"><x-pagination :paginator="$notifications" /></div>
</div>
@endsection
