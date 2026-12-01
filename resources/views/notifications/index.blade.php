@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="container-fluid py-4" style="max-width: 920px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <p class="text-uppercase small fw-semibold mb-1" style="color: #71806C; letter-spacing: .12em;">Your account</p>
                <h1 class="serif mb-1" style="color: var(--sw-dark);">Notifications</h1>
                <p class="text-muted mb-0">{{ $unreadCount }} unread notification{{ $unreadCount === 1 ? '' : 's' }}</p>
            </div>
            @if ($unreadCount)
                <form method="post" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('patch')
                    <button class="btn btn-sw-light" type="submit">Mark all as read</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="sw-card text-center py-5">
                <i class="bi bi-bell-slash fs-2" aria-hidden="true"></i>
                <h2 class="h5 mt-3">No notifications yet</h2>
                <p class="text-muted mb-0">Updates about your transactions, budgets, goals, and account will appear here.</p>
            </div>
        @else
            <div class="sw-card">
                <div class="sw-notification-list">
                    @foreach ($notifications as $notification)
                        @include('notifications.partials.item', ['notification' => $notification])
                    @endforeach
                </div>
                <div class="mt-3">{{ $notifications->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif
    </div>
@endsection
