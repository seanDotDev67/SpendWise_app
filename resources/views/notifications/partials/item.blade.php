@php
    $category = ucfirst((string) ($notification->data['category'] ?? 'update'));
    $isUnread = $notification->read_at === null;
@endphp
<article class="sw-notification-item {{ $isUnread ? 'is-unread' : '' }}" @if ($isUnread) aria-label="Unread notification" @endif>
    <h3>{{ $notification->data['title'] ?? 'SpendWise update' }}</h3>
    <p>{{ $notification->data['message'] ?? '' }}</p>
    <div class="sw-notification-meta">
        <span>{{ $category }}</span>
        <span>{{ $isUnread ? 'Unread' : 'Read' }}</span>
        <time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->toDayDateTimeString() }}">
            {{ $notification->created_at->diffForHumans() }}
        </time>
    </div>
    <div class="sw-notification-actions">
        @if ($isUnread)
            <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                @method('patch')
                <button type="submit" class="sw-notification-action">Mark as read</button>
            </form>
        @else
            <span class="text-muted small">Read</span>
        @endif
        <form method="post" action="{{ route('notifications.destroy', $notification->id) }}">
            @csrf
            @method('delete')
            <button type="submit" class="sw-notification-action">Delete</button>
        </form>
    </div>
</article>
