@extends('layouts.app')

@section('title', 'Account recovery')

@section('content')
    <div class="container-fluid py-5" style="max-width: 860px;">
        <section class="sw-card p-4 p-md-5" style="border: 1px solid rgba(181, 71, 82, .25);">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 48px; height: 48px; background: #FFE3E3; color: #963A44;">
                    <i class="bi bi-clock-history fs-4" aria-hidden="true"></i>
                </div>
                <div>
                    <p class="text-uppercase small fw-semibold mb-1" style="color: #963A44; letter-spacing: .12em;">Recovery period active</p>
                    <h1 class="serif mb-2" style="color: var(--sw-dark);">Your account is pending deletion</h1>
                    <p class="text-muted mb-0">
                        Your SpendWise features are temporarily unavailable. Cancel your request before the recovery period ends to restore your account and keep your data.
                    </p>
                </div>
            </div>

            <div class="row g-3 my-4">
                <div class="col-12 col-sm-6">
                    <div class="sw-card-beige p-3 h-100">
                        <div class="small text-muted">Scheduled permanent deletion</div>
                        <strong>{{ $user->deletion_scheduled_at->toDayDateTimeString() }}</strong>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="sw-card-beige p-3 h-100">
                        <div class="small text-muted">Time remaining</div>
                        <strong>{{ $user->deletion_scheduled_at->isFuture() ? $user->deletion_scheduled_at->diffForHumans() : 'Recovery period expired' }}</strong>
                    </div>
                </div>
            </div>

            @if ($errors->has('deletion'))
                <div class="alert alert-danger" role="alert">{{ $errors->first('deletion') }}</div>
            @endif

            @if ($user->deletion_scheduled_at->isFuture())
                <form method="post" action="{{ route('account.deletion.cancel') }}"
                      onsubmit="return confirm('Cancel your scheduled account deletion and restore your SpendWise account?')">
                    @csrf
                    <button class="btn btn-sw-dark" type="submit">
                        <i class="bi bi-arrow-counterclockwise me-2" aria-hidden="true"></i>Cancel Account Deletion
                    </button>
                </form>
            @else
                <p class="alert alert-warning mb-0" role="status">
                    The recovery period has expired. Cancellation is no longer available.
                </p>
            @endif

            <form method="post" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="btn btn-link px-0 text-muted" type="submit">Sign out</button>
            </form>
        </section>
    </div>
@endsection
