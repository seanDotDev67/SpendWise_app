<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SpendWise - @yield('title', 'Dashboard')</title>
    <link rel="icon" href="{{ asset('images/spendwise-logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            /* Same viewport-based unit as the Categories page: 1 unit = 1% of the 1728px design width */
            --sw-u: max(min(1vw, 1.547vh), 5px);
            --sw-side-w: calc(var(--sw-u) * 19);
            --sw-bg: #e8e1cc;
            --sw-cream: #fffbe8;
            --sw-sidebar: #8b9b72;
            --sw-sidebar-dark: #7e8e65;
            --sw-dark: #2F4A3A;
            --sw-card: #FAFAF8;
            --sw-card-beige: #F4F0E4;
            --sw-pink: #FFE3E3;
            --sw-pink-dark: #EB6A78;
            --sw-track: #DAD8D2;
        }

        body { min-width: 320px; background: linear-gradient(90deg, var(--sw-cream) 0, var(--sw-cream) var(--sw-side-w), var(--sw-bg) 100%) fixed; animation: sw-fade .4s ease-out; color: var(--sw-dark); font-family: 'Inter', sans-serif; }
        .serif { font-family: 'Cormorant Garamond', serif; }
        .sw-app { min-height: 100vh; min-height: 100dvh; }
        /* Sticky footer: the main column fills the viewport and the page content grows, pushing the footer down. */
        .sw-main { min-width: 0; display: flex; flex-direction: column; }
        .sw-main > .sw-page-content { flex: 1 0 auto; min-width: 0; }
        .sw-main > .sw-footer { flex-shrink: 0; }
        @media (min-width: 992px) {
            .sw-app > .sw-main {
                flex: 0 0 calc(100% - var(--sw-side-w));
                width: calc(100% - var(--sw-side-w));
                margin-left: var(--sw-side-w);
            }
        }

        /* ================= SIDEBAR ================= */
        .sw-sidebar {
            position: fixed; inset: 0 auto 0 0; z-index: 1020;
            width: var(--sw-side-w); height: 100vh; height: 100dvh; flex-shrink: 0;
            background: var(--sw-sidebar); border-radius: 0 calc(var(--sw-u) * 3.7) calc(var(--sw-u) * 3.7) 0;
            display: flex; flex-direction: column; overflow: hidden;
            line-height: normal; -webkit-font-smoothing: antialiased;
        }
        .sw-brand {
            height: calc(var(--sw-u) * 7.3); flex: none; display: flex; align-items: center; gap: calc(var(--sw-u) * .9);
            padding: 0 calc(var(--sw-u) * 1) 0 calc(var(--sw-u) * 1.8); background: var(--sw-sidebar-dark);
            color: #fff; text-decoration: none;
        }
        .sw-brand .logo { width: calc(var(--sw-u) * 4); height: auto; display: block; }
        .sw-brand h1 { font-size: calc(var(--sw-u) * 2.4); font-weight: 600; line-height: 1; margin: 0; color: #fff; }
        .sw-brand small { display: block; line-height: normal; font-size: calc(var(--sw-u) * .95); color: #f3f3e8; margin-top: calc(var(--sw-u) * .25); white-space: nowrap; }
        .sw-nav { margin-top: calc(var(--sw-u) * 4.6); flex: none; }
        .sw-nav a {
            position: relative;
            display: flex; align-items: center; gap: calc(var(--sw-u) * 2.2); height: calc(var(--sw-u) * 4.6); padding-left: calc(var(--sw-u) * 3.4);
            color: #fff; text-decoration: none; font-size: calc(var(--sw-u) * 1.35); font-weight: 500;
            transition: background .25s ease;
        }
        .sw-nav a i { font-size: calc(var(--sw-u) * 1.7); }
        .sw-nav a:hover { background: rgba(255, 255, 255, .08); }
        .sw-nav a.active {
            margin-left: calc(var(--sw-u) * 1.4); padding-left: calc(var(--sw-u) * 2);
            background: var(--sw-cream); border-radius: calc(var(--sw-u) * 2.3) 0 0 calc(var(--sw-u) * 2.3);
            color: var(--sw-dark); font-weight: 600;
        }
        .sw-nav a.active::before, .sw-nav a.active::after {
            content: ""; position: absolute; right: 0; width: calc(var(--sw-u) * 3.4); height: calc(var(--sw-u) * 3.4); pointer-events: none;
        }
        .sw-nav a.active::before { top: calc(var(--sw-u) * -3.4); background: radial-gradient(circle at 0 0, transparent calc(var(--sw-u) * 3.4), var(--sw-cream) calc(var(--sw-u) * 3.4)); }
        .sw-nav a.active::after { bottom: calc(var(--sw-u) * -3.4); background: radial-gradient(circle at 0 100%, transparent calc(var(--sw-u) * 3.4), var(--sw-cream) calc(var(--sw-u) * 3.4)); }
        .sw-logout { margin: auto 0 calc(var(--sw-u) * 3); }
        .sw-logout button {
            display: flex; width: 100%; align-items: center; gap: calc(var(--sw-u) * 2.2); height: calc(var(--sw-u) * 4.6); padding: 0 0 0 calc(var(--sw-u) * 3.4);
            border: 0; background: transparent; color: #fff; text-align: left; font: inherit; font-size: calc(var(--sw-u) * 1.35); font-weight: 500;
            transition: background .25s ease;
        }
        .sw-logout button i { font-size: calc(var(--sw-u) * 1.7); }
        .sw-logout button:hover { background: rgba(255, 255, 255, .08); }
        .sw-logout button:focus-visible { outline: 3px solid rgba(250, 247, 238, .8); outline-offset: -4px; }

        /* ================= TOPBAR ================= */
        .sw-topbar { position: sticky; top: 0; z-index: 1010; background-color: var(--sw-bg); border-bottom: 4px solid rgba(221, 213, 191, .7); }
        .sw-search-wrap { max-width: 375px; width: 100%; }
        .sw-search { background: #D8D3BF; border-radius: 8px; padding: 8px 16px; color: #5c6b55; width: 100%; }
        .sw-search input { background: transparent; border: 0; outline: 0; width: 100%; font-size: 14px; }
        .sw-search input::-webkit-search-cancel-button { cursor: pointer; }
        .sw-search-btn { border: 0; background: transparent; padding: 0; color: inherit; display: inline-flex; }
        .sw-search:focus-within { box-shadow: 0 0 0 3px rgba(47, 74, 58, .25); }
        .sw-search-results {
            position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 1030;
            max-height: 360px; overflow-y: auto; background: var(--sw-card); border-radius: 10px;
            box-shadow: 0 12px 30px rgba(47, 74, 58, .18); padding: 6px;
        }
        .sw-sr-group { padding: 8px 10px 4px; font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #7b8869; }
        .sw-sr-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; color: var(--sw-dark); text-decoration: none; font-size: 14px; }
        .sw-sr-item i { font-size: 16px; color: var(--sw-sidebar); }
        .sw-sr-item span { min-width: 0; display: flex; flex-direction: column; }
        .sw-sr-item b { font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sw-sr-item small { color: #7b8869; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sw-sr-item:hover, .sw-sr-item.is-active { background: rgba(127, 148, 104, .18); color: var(--sw-dark); }
        .sw-sr-empty { padding: 14px 10px; font-size: 14px; color: #7b8869; }
        .sw-avatar { width: 40px; height: 40px; flex: 0 0 40px; aspect-ratio: 1 / 1; overflow: hidden; border-radius: 50%; background: #D96B7A; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 500; }
        .sw-profile-link { color: inherit; text-decoration: none; border-radius: 999px; }
        .sw-profile-link:hover { color: var(--sw-dark); }
        .sw-profile-link:focus-visible { outline: 3px solid rgba(47, 74, 58, .45); outline-offset: 4px; }
        .sw-notification-dropdown { position: relative; }
        .sw-notification-trigger { position: relative; display: inline-flex; width: 42px; height: 42px; align-items: center; justify-content: center; border: 0; border-radius: 50%; background: transparent; color: var(--sw-dark); cursor: pointer; list-style: none; }
        .sw-notification-trigger::-webkit-details-marker { display: none; }
        .sw-notification-trigger:hover, .sw-notification-dropdown[open] .sw-notification-trigger { background: rgba(127, 148, 104, .16); }
        .sw-notification-trigger:focus-visible, .sw-notification-panel a:focus-visible, .sw-notification-panel button:focus-visible { outline: 3px solid rgba(47, 74, 58, .4); outline-offset: 2px; }
        .sw-notification-count { position: absolute; top: 0; right: 0; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 999px; background: #B54752; color: #fff; font-size: 10px; font-weight: 700; line-height: 18px; text-align: center; }
        .sw-notification-panel { position: absolute; top: calc(100% + 10px); right: 0; z-index: 1040; width: min(360px, calc(100vw - 24px)); max-height: min(72vh, 560px); overflow: auto; padding: 14px; border: 1px solid rgba(47, 74, 58, .12); border-radius: 14px; background: var(--sw-card); box-shadow: 0 14px 36px rgba(47, 74, 58, .2); color: var(--sw-dark); }
        .sw-notification-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-bottom: 10px; border-bottom: 1px solid rgba(47, 74, 58, .12); }
        .sw-notification-heading strong { font-family: 'Cormorant Garamond', serif; font-size: 21px; }
        .sw-notification-heading form, .sw-notification-actions form { margin: 0; }
        .sw-notification-link, .sw-notification-action { padding: 0; border: 0; background: transparent; color: #52724E; font: inherit; font-size: 12px; text-decoration: underline; cursor: pointer; }
        .sw-notification-list { display: grid; gap: 8px; padding: 10px 0; }
        .sw-notification-item { padding: 10px; border-radius: 10px; background: #F4F0E4; }
        .sw-notification-item.is-unread { background: #edf2e8; box-shadow: inset 3px 0 #7f9468; }
        .sw-notification-item h3 { margin: 0; color: var(--sw-dark); font-size: 13px; font-weight: 600; }
        .sw-notification-item p { margin: 4px 0; color: #59645A; font-size: 12px; line-height: 1.45; }
        .sw-notification-meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: #72796F; font-size: 10px; }
        .sw-notification-actions { display: flex; gap: 12px; margin-top: 6px; }
        .sw-notification-empty { padding: 22px 10px; color: #72796F; font-size: 13px; text-align: center; }
        .sw-notification-footer { padding-top: 10px; border-top: 1px solid rgba(47, 74, 58, .12); text-align: center; }

        /* ================= MOBILE NAV ================= */
        .sw-mobile-nav {
            position: fixed; right: 12px; bottom: calc(10px + env(safe-area-inset-bottom)); left: 12px; z-index: 1050;
            display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 2px;
            width: min(540px, calc(100% - 24px)); margin-inline: auto; padding: 8px;
            border: 1px solid rgba(47, 74, 58, .12); border-radius: 18px;
            background: var(--sw-card); box-shadow: 0 8px 24px rgba(47, 74, 58, .18);
        }
        .sw-mobile-nav a, .sw-mobile-logout button {
            display: flex; min-width: 0; min-height: 54px; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
            padding: 5px 2px; border: 0; border-radius: 12px;
            background: transparent; color: var(--sw-dark); font: inherit; font-size: 10px; line-height: 1.1;
            text-decoration: none; white-space: nowrap; cursor: pointer;
            transition: background-color .2s ease, color .2s ease;
        }
        .sw-mobile-nav a i, .sw-mobile-logout button i { font-size: 17px; line-height: 1; }
        .sw-mobile-nav a.active { background: var(--sw-dark); color: #fff; }
        .sw-mobile-nav a:hover, .sw-mobile-logout button:hover { background: rgba(127, 148, 104, .16); }
        .sw-mobile-nav a.active:hover { background: var(--sw-dark); }
        .sw-mobile-logout { min-width: 0; margin: 0; }
        .sw-mobile-nav a:focus-visible, .sw-mobile-logout button:focus-visible { outline: 3px solid rgba(47, 74, 58, .45); outline-offset: 1px; }

        /* ================= SHARED COMPONENTS ================= */
        .sw-card { background: var(--sw-card); border-radius: 12px; box-shadow: 0 2px 6px rgba(0, 0, 0, .08); padding: clamp(12px, 1.3vw, 16px); min-width: 0; transition: box-shadow .2s ease; }
        .sw-card:hover { box-shadow: 0 10px 26px rgba(47, 74, 58, .1); }
        .sw-card-beige { background: var(--sw-card-beige); border-radius: 12px; box-shadow: 0 2px 6px rgba(0, 0, 0, .08); }
        .sw-stat { border-radius: 12px; padding: clamp(12px, 1.3vw, 16px); height: 100%; min-width: 0; border: 1px solid rgba(47, 74, 58, .4); transition: box-shadow .2s ease; }
        .sw-stat:hover { box-shadow: 0 10px 26px rgba(47, 74, 58, .1); }
        .sw-stat.beige { background: var(--sw-card-beige); }
        .sw-stat.pink { background: var(--sw-pink); }
        .sw-stat.selected { border: 2px solid var(--sw-pink-dark); }
        .sw-stat-icon { width: 32px; height: 32px; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .sw-stat-value { font-size: clamp(1.05rem, 1.6vw, 1.45rem); font-weight: 600; margin: 4px  0 12px; letter-spacing: -.035em; overflow-wrap: anywhere; }
        .dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; border: 1px solid rgba(0, 0, 0, .05); }
        .btn-sw-dark { background: var(--sw-dark); color: #fff; border-radius: 6px; padding: 12px; box-shadow: 0 2px 4px rgba(0, 0, 0, .25); transition: background-color .2s ease; }
        .btn-sw-dark:hover { background: #263d30; color: #fff; }
        .btn-sw-light { background: #EFEBDF; color: var(--sw-dark); border-radius: 6px; padding: 12px 24px; box-shadow: 0 2px 4px rgba(0, 0, 0, .15); transition: background-color .2s ease; }
        .btn-sw-light:hover { background: #e6e1d2; color: var(--sw-dark); }
        .btn-sw-dark:focus-visible, .btn-sw-light:focus-visible, .sw-nav a:focus-visible { outline: 3px solid rgba(47, 74, 58, .45); outline-offset: 3px; }

        /* ================= PAGE TRANSITION ================= */
        @keyframes sw-fade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes sw-page-enter { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }

        /* ===== FIT-TO-ONE-SCREEN MODE (only when page passes ['fit' => true]) ===== */
        @if ($fit ?? false)
            html, body { height: 100%; overflow: hidden; }
            .sw-viewport { height: 100vh; height: 100dvh; overflow: hidden; }
            .sw-fit { transform-origin: top left; will-change: transform; }
            @media (max-width: 1199.98px) {
                html, body { height: auto; overflow: auto; }
                .sw-viewport { height: auto; overflow: visible; }
            }
        @endif

        /* ================= RESPONSIVE TOPBAR ================= */
        @media (max-width: 991.98px) {
            .sw-sidebar { display: none !important; }
            .sw-app > .sw-main { width: 100%; margin-left: 0; }
            .sw-main { padding: 0 16px calc(92px + env(safe-area-inset-bottom)) !important; }
            .sw-topbar { flex-wrap: wrap; gap: 12px !important; }
            .sw-topbar-actions { order: 1; width: 100%; justify-content: flex-end; }
            .sw-search-wrap { order: 2; flex: 1 1 100%; max-width: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; transition-duration: .01ms !important; }
            .sw-page-content { opacity: 1; transform: none; }
        }
    </style>

    @stack('styles')
    @include('layouts.partials.motion-styles')
    @include('layouts.partials.theme-styles')
</head>

@php
    $user = auth()->user();
    $navigationItems = [
        ['Dashboard', 'dashboard', 'bi-grid-1x2-fill'],
        ['Transactions', 'transactions.page', 'bi-arrow-left-right'],
        ['Categories', 'categories.index', 'bi-tag'],
        ['Budgets', 'budgets.index', 'bi-piggy-bank'],
        ['Reports', 'reports.index', 'bi-bar-chart'],
        ['Profile', 'profile.edit', 'bi-person-circle'],
    ];
@endphp

<body data-theme="{{ $user?->theme ?? 'light' }}" data-reduced-motion="{{ $user?->reduced_motion ? 'true' : 'false' }}">
@if ($fit ?? false)
<div class="sw-viewport">
    <div class="sw-fit" id="swFit">
@endif
        <div class="sw-app d-flex">

            @include('layouts.partials.sidebar')

            {{-- ================= MAIN ================= --}}
            <main class="sw-main flex-grow-1 px-3 px-lg-4">
                @include('layouts.partials.header', ['user' => $user])

                <section class="sw-page-content">
                    @if (session('status'))
                        @php
                            $statusMessages = [
                                'profile-updated' => 'Your profile details have been saved.',
                                'preferences-updated' => 'Your preferences have been saved.',
                                'profile-photo-updated' => 'Your profile photo has been updated.',
                                'profile-photo-deleted' => 'Your profile photo has been removed.',
                                'google-reauthenticated' => 'Google identity confirmed. You can now submit your deletion request.',
                            ];
                        @endphp
                        <div class="alert alert-success alert-dismissible fade show mt-3 mb-0" role="alert">
                            {{ $statusMessages[session('status')] ?? session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @yield('content')
                </section>
                @include('layouts.partials.site-footer')
            </main>
        </div>
@if ($fit ?? false)
    </div>
</div>
@endif

@include('layouts.partials.skeleton')
@include('layouts.partials.submit-guard')
@include('layouts.partials.motion')
@include('layouts.partials.cursor')
@include('layouts.partials.ai-companion')
@include('layouts.partials.footer')
</body>
</html>