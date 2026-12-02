@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
        @property --sw-donut-progress {
            syntax: '<percentage>';
            inherits: false;
            initial-value: 0%;
        }

        .sw-transaction-description { min-width: 0; }

        /* Donut */
        .sw-donut { position: relative; width: 140px; height: 140px; border-radius: 50%; flex-shrink: 0; }
        .sw-donut::before {
            position: absolute; z-index: 0; inset: 0; border-radius: inherit; content: "";
            background: var(--sw-donut-gradient);
            -webkit-mask: conic-gradient(#000 0 var(--sw-donut-progress), transparent var(--sw-donut-progress) 100%);
            mask: conic-gradient(#000 0 var(--sw-donut-progress), transparent var(--sw-donut-progress) 100%);
            animation: sw-donut-sweep .9s .12s cubic-bezier(.2, .7, .25, 1) both;
        }
        .sw-donut-hole {
            position: absolute; z-index: 1; inset: 26px; border-radius: 50%; background: var(--sw-card);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            box-shadow: inset 0 1px 4px rgba(0, 0, 0, .1);
        }
        .dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; border: 1px solid rgba(0, 0, 0, .05); }

        /* Progress bars */
        .sw-track { height: 5px; border-radius: 99px; background: var(--sw-track); }
        .sw-fill { height: 100%; border-radius: 99px; }

        /* Calendar */
        .sw-cal { display: grid; grid-template-columns: repeat(8, 1fr); row-gap: 8px; text-align: center; font-size: 9px; }
        .sw-cal .head { color: #E0707E; }
        .sw-cal .wk { background: #F6DADD; color: #D98E96; border-radius: 4px; padding: 0 4px; margin: 0 auto; }
        .sw-cal .day { width: 20px; height: 20px; margin: 0 auto; display: flex; align-items: center; justify-content: center; border-radius: 4px; }
        .sw-cal .day.weekend { color: #E0707E; }
        .sw-cal .day.today { background: var(--sw-dark); color: #fff; }

        /* Buttons */
        .btn-sw-dark { background: var(--sw-dark); color: #fff; border-radius: 6px; padding: 12px; box-shadow: 0 2px 4px rgba(0, 0, 0, .25); }
        .btn-sw-dark:hover { background: #263d30; color: #fff; }
        .btn-sw-light { background: #EFEBDF; color: var(--sw-dark); border-radius: 6px; padding: 12px 24px; box-shadow: 0 2px 4px rgba(0, 0, 0, .15); }
        .btn-sw-light:hover { background: #e6e1d2; color: var(--sw-dark); }

        .sw-right { border-left: 2px solid #DDD5BF; }
        @media (max-width: 1199.98px) { .sw-right { border-left: 0; } }
        .badge-insight { background: #B8F0C0; color: #1f6b33; font-size: 8px; font-weight: 400; }
    .sw-habit { background: #fff; border: 1px solid #DDD5BF; }
    .sw-habit-warning { border-left: 4px solid #D98E96; }
    .sw-habit-positive { border-left: 4px solid #7F9468; }
    .sw-habit-neutral { border-left: 4px solid #B8A98A; }
    .sw-habit-bars { display: flex; align-items: flex-end; gap: 6px; height: 64px; }
    .sw-habit-bar-col { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; font-size: 9px; color: #6b6b6b; }
    .sw-habit-bar { width: 100%; background: #D9D2BC; border-radius: 4px 4px 0 0; }
    .sw-habit-bar.on { background: #2F4A3A; }
    .sw-habit-track { height: 8px; background: #EFE9D6; border-radius: 4px; overflow: hidden; }
    .sw-habit-fill { height: 100%; background: #B8A98A; border-radius: 4px; }
    .sw-habit-fill.on { background: #2F4A3A; }
    .sw-habit-dot { width: 10px; height: 10px; border-radius: 50%; background: #E3DCC6; }
    .sw-habit-dot.on { background: #2F4A3A; }
        .sw-coach { border: 1px solid rgba(47, 74, 58, .12); }
        .sw-coach-title { color: var(--sw-dark); }
        .sw-coach-message { font-size: 12px; line-height: 1.65; }
        .sw-coach-focus { border-left: 3px solid var(--sw-sidebar); background: rgba(255, 255, 255, .55); }

        .sw-page-title { font-size: clamp(1.75rem, 3vw, 2.5rem); }
        .sw-stat-value { font-size: clamp(1.05rem, 1.6vw, 1.45rem); letter-spacing: -.035em; overflow-wrap: anywhere; }
        .sw-donut { width: clamp(96px, 9.5vw, 124px); height: clamp(96px, 9.5vw, 124px); }
        .sw-donut-hole { inset: 19%; text-align: center; padding: 6px; }
        .sw-spending-breakdown { flex-wrap: wrap; }
        .sw-spending-legend { display: grid; width: 100%; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 12px; row-gap: 8px; }
        .sw-spending-legend li { display: flex; min-width: 0; align-items: flex-start; gap: 7px; overflow-wrap: anywhere; }
        .sw-spending-legend-copy { display: grid; min-width: 0; flex: 1; gap: 2px; }
        .sw-spending-legend-copy strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sw-spending-legend-copy small, .sw-spending-share { color: inherit; opacity: .72; white-space: nowrap; }
        .sw-calendar-card { max-width: 420px; margin-inline: auto; }
        .sw-cal { font-size: 10px; }
        .sw-cal .day { width: 22px; height: 22px; }
        .sw-progress-item { min-width: 0; }
        .sw-progress-value { white-space: nowrap; }
        .sw-fill { transform: scaleX(0); transform-origin: left center; animation: sw-progress-in .9s cubic-bezier(.2, .7, .25, 1) forwards; }
        .sw-entrance { opacity: 0; animation: sw-enter .55s cubic-bezier(.2, .7, .25, 1) forwards; }
        .sw-entrance:nth-child(2) { animation-delay: .07s; }
        .sw-entrance:nth-child(3) { animation-delay: .14s; }
        .sw-entrance:nth-child(4) { animation-delay: .21s; }
        .sw-entrance:nth-child(5) { animation-delay: .28s; }
        .sw-stat:hover, .sw-card:hover { box-shadow: 0 10px 26px rgba(47, 74, 58, .1); }
        .btn-sw-dark:focus-visible, .btn-sw-light:focus-visible {
            outline: 3px solid rgba(47, 74, 58, .45);
            outline-offset: 3px;
        }
        .sw-empty-state { display: flex; min-height: 100%; flex-direction: column; justify-content: center; padding: 24px; }
        .sw-cashflow-waterfall { overflow-x: auto; margin: 4px -4px 0; scrollbar-color: rgba(47, 74, 58, .25) transparent; }
        .sw-cashflow-waterfall svg { display: block; width: 100%; min-width: 540px; }
        .sw-cashflow-grid, .sw-trend-grid { stroke: rgba(47, 74, 58, .12); stroke-width: 1; }
        .sw-cashflow-zero { stroke: rgba(47, 74, 58, .5); stroke-width: 1.5; }
        .sw-cashflow-axis, .sw-cashflow-label, .sw-trend-axis, .sw-trend-month { fill: #78847d; font-family: Inter, sans-serif; }
        .sw-cashflow-axis, .sw-trend-axis { font-size: 10px; }
        .sw-cashflow-label { fill: var(--sw-dark); font-size: 11px; font-weight: 600; }
        .sw-cashflow-bar { stroke: none; }
        .sw-cashflow-bar.income { fill: #24835e; }
        .sw-cashflow-bar.expenses { fill: #df7580; }
        .sw-cashflow-bar.net-positive { fill: #6885c8; }
        .sw-cashflow-bar.net-negative { fill: #bd5d69; }
        .sw-cashflow-connector { stroke: rgba(47, 74, 58, .45); stroke-width: 1; stroke-dasharray: 4 4; }
        .sw-cashflow-mark { fill: #6885c8; stroke: #fafaf8; stroke-width: 2; cursor: pointer; }
        .sw-waterfall-legend { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 6px; color: #78847d; font-size: 10px; }
        .sw-waterfall-legend span { display: inline-flex; align-items: center; gap: 5px; }
        .sw-waterfall-legend i { width: 9px; height: 9px; border-radius: 2px; background: #24835e; }
        .sw-waterfall-legend .expense i { background: #df7580; }
        .sw-waterfall-legend .net i { border-radius: 50%; background: #6885c8; }
        .sw-trend-scroll { overflow-x: auto; margin-top: 10px; scrollbar-color: rgba(47, 74, 58, .25) transparent; }
        .sw-trend-scroll svg { display: block; width: 100%; min-width: 620px; overflow: visible; }
        .sw-trend-area { fill: rgba(223, 117, 128, .15); }
        .sw-trend-line { fill: none; stroke: #df7580; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
        .sw-trend-point { fill: #df7580; stroke: #fafaf8; stroke-width: 2.5; cursor: pointer; }
        .sw-trend-month { font-size: 10px; }
        .sw-trend-empty { padding: 32px 12px; color: #78847d; font-size: 12px; text-align: center; }
        .sw-transaction-row + .sw-transaction-row { border-top: 1px solid rgba(47, 74, 58, .1); }
        @keyframes sw-enter { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes sw-progress-in { to { transform: scaleX(var(--sw-progress, 1)); } }
        @keyframes sw-donut-sweep { to { --sw-donut-progress: 100%; } }

        @media (max-width: 991.98px) {
            .sw-right { padding: 0; }
            .sw-calendar-card { max-width: none; }
        }
        @media (max-width: 767.98px) {
            .sw-page-title { font-size: clamp(2rem, 8vw, 2.65rem); }
            .sw-spending-breakdown { gap: 18px !important; }
            .sw-calendar-card { margin-bottom: 20px !important; }
            .sw-empty-state { min-height: 150px; }
        }
        @media (max-width: 420px) {
            .sw-stat { padding: 12px; }
            .sw-stat-value { font-size: clamp(1.05rem, 5vw, 1.3rem); }
            .sw-progress-row { align-items: flex-start !important; gap: 8px !important; }
            .sw-progress-value { font-size: 10px !important; }
            .sw-spending-legend { column-gap: 8px; font-size: 10px !important; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; transition-duration: .01ms !important; }
            .sw-entrance { opacity: 1; }
            .sw-fill { transform: scaleX(var(--sw-progress, 1)); }
        }
</style>
@endpush

@php
    $greeting = $now->hour < 12 ? 'Good morning' : ($now->hour < 18 ? 'Good afternoon' : 'Good evening');

    // Calendar
    $first       = $now->copy()->startOfMonth();
    $daysInMonth = $now->daysInMonth;
    $offset      = $first->dayOfWeekIso - 1;
    $weeks       = (int) ceil(($offset + $daysInMonth) / 7);
    $calendarStart = $first->copy()->subDays($offset);

@endphp

@section('content')
<div id="dashboard-content" class="row g-3 mt-2">

                    {{-- ============ LEFT / CENTER ============ --}}
                    <div class="col-xl-9">
                        <h2 class="sw-page-title serif fw-semibold mb-1">{{ $greeting }}, {{ $firstName }}!</h2>
                        <p class="mb-3">Here's your financial overview for {{ $now->format('F Y') }}.</p>

                        {{-- Stat cards --}}
                        <div class="row g-3">
                            <div class="col-6 col-lg-3">
                                <div class="sw-stat rounded-2xl shadow-sm bg-white border-gray-100 sw-entrance">
                                    <div class="sw-stat-icon" style="background:var(--sw-sidebar)"><i class="bi bi-wallet2"></i></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400 mt-2">All-time balance</div>
                                    <div class="sw-stat-value text-2xl font-bold text-gray-800 dark:text-gray-100">₱ {{ number_format($balance, 2) }}</div>
                                    <small class="text-xs text-gray-500 dark:text-gray-400">Income less expenses to date</small>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="sw-stat rounded-2xl shadow-sm bg-rose-50 dark:bg-[#3b2a2f] border-rose-100 sw-entrance">
                                    <div class="sw-stat-icon" style="background:var(--sw-pink-dark)"><i class="bi bi-arrow-down"></i></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400 mt-2">Income this month</div>
                                    <div class="sw-stat-value text-2xl font-bold text-gray-800 dark:text-gray-100">₱ {{ number_format($income, 2) }}</div>
                                    <small class="text-xs text-gray-500 dark:text-gray-400">{{ $now->format('F Y') }}</small>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="sw-stat rounded-2xl shadow-sm bg-rose-50 dark:bg-[#3b2a2f] border-rose-100 sw-entrance">
                                    <div class="sw-stat-icon" style="background:var(--sw-pink-dark)"><i class="bi bi-arrow-up"></i></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400 mt-2">Expenses this month</div>
                                    <div class="sw-stat-value text-2xl font-bold text-gray-800 dark:text-gray-100">₱ {{ number_format($expenses, 2) }}</div>
                                    <small class="text-xs text-gray-500 dark:text-gray-400">{{ $now->format('F Y') }}</small>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="sw-stat rounded-2xl shadow-sm bg-white border-gray-100 sw-entrance">
                                    <div class="sw-stat-icon" style="background:var(--sw-sidebar)"><i class="bi bi-bullseye"></i></div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400 mt-2">Income spent this month</div>
                                    <div class="sw-stat-value text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $incomeSpentPercentage }}%</div>
                                    <small class="text-xs text-gray-500 dark:text-gray-400">{{ $income > 0 ? 'Of recorded income' : 'No income recorded yet' }}</small>
                                </div>
                            </div>
                        </div>

                        {{-- Monthly spending overview and category breakdown --}}
                        <div class="row g-3 mt-1">
                            <div class="col-lg-6">
                                <div class="sw-card rounded-2xl shadow-sm bg-white p-6 h-100 sw-entrance">
                                    <h3 class="serif fw-bold fs-5 mb-0">Spending Overview</h3>
                                    <small class="text-muted" style="font-size:10px">This Month · {{ $now->format('F Y') }}</small>

                                    <div class="sw-spending-breakdown d-flex align-items-center gap-4 mt-3">
                                        <div class="sw-donut" role="img" aria-label="Spending by category this month" style="--sw-donut-gradient: {{ $donut }}"
                                             data-hl-group="dash"
                                             data-donut="{{ json_encode($spendingCategories->map(fn ($c) => ['n' => $c['name'], 'v' => (float) $c['spent'], 'a' => '₱'.number_format($c['spent'], 2), 'p' => $c['percentage'], 'c' => $c['color']])->values()) }}">
                                            <div class="sw-donut-hole">
                                                <span class="fs-6 fw-semibold">₱{{ number_format($totalSpent, 2) }}</span>
                                                <span style="font-size:9px">This month</span>
                                            </div>
                                        </div>
                                        <ul class="sw-spending-legend list-unstyled mb-0" style="font-size:10px">
                                            @forelse ($spendingCategories as $category)
                                                <li class="d-flex align-items-center gap-2 mb-2" data-hl="dash:{{ $loop->index }}">
                                                    <span class="dot" style="background: {{ $category['color'] }}"></span>
                                                    <span class="sw-spending-legend-copy">
                                                        <strong>{{ $category['name'] }}</strong>
                                                        <small>₱{{ number_format($category['spent'], 2) }}</small>
                                                    </span>
                                                    <span class="sw-spending-share">{{ $category['percentage'] }}%</span>
                                                </li>
                                            @empty
                                                <li class="text-muted">No expenses recorded this month.</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="sw-card rounded-2xl shadow-sm bg-white h-100 sw-entrance">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h3 class="serif fw-bold fs-5 mb-0">Spending by category</h3>
                                            <small class="text-muted" style="font-size:10px">Ranked by this month’s recorded expenses</small>
                                        </div>
                                        @if (Route::has('categories.index'))
                                            <a href="{{ route('categories.index') }}" class="text-dark text-decoration-none" style="font-size:9px">Categories</a>
                                        @endif
                                    </div>

                                    <div class="mt-2">
                                        @forelse ($spendingCategories as $category)
                                            <div class="sw-progress-item d-flex align-items-center gap-3 mb-2"
                                                 data-tip-title="{{ $category['name'] }}" data-tip-color="{{ $category['color'] }}"
                                                 data-tip-rows="{{ json_encode([['l' => 'Spent', 'v' => '₱'.number_format($category['spent'], 2)], ['l' => 'Share of expenses', 'v' => $category['percentage'].'%']]) }}"
                                                 data-hl="dash:{{ $loop->index }}">
                                                <span class="dot" style="background: {{ $category['color'] }}; width:16px; height:16px"></span>
                                                <div class="flex-grow-1">
                                                    <div class="sw-progress-row d-flex justify-content-between gap-2" style="font-size:10px">
                                                        <span class="fw-semibold">{{ $category['name'] }}</span>
                                                        <span class="sw-progress-value">₱ {{ number_format($category['spent'], 2) }} <span class="text-muted">· {{ $category['percentage'] }}%</span></span>
                                                    </div>
                                                    <div class="sw-track mt-1">
                                                        <div class="sw-fill" style="--sw-progress: {{ $category['percentage'] / 100 }}; width: 100%; background: {{ $category['color'] }}"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <p class="small text-muted mb-0">Your expense categories will appear here after you record spending.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-12">
                                <section class="sw-card sw-entrance" aria-labelledby="spending-trend-title">
                                    <div class="d-flex align-items-start justify-content-between gap-3">
                                        <div>
                                            <h3 id="spending-trend-title" class="serif fw-bold fs-5 mb-0">Spending trend</h3>
                                            <small class="text-muted" style="font-size:10px">Recorded expenses by month · last six months</small>
                                        </div>
                                        <span class="sw-stat-icon" style="background:var(--sw-pink-dark)"><i class="bi bi-graph-down"></i></span>
                                    </div>
                                    <x-dashboard-spending-trend :months="$spendingTrend" />
                                </section>
                            </div>
                        </div>

                        {{-- Bottom row --}}
                        <div class="row g-3 mt-1">
                            <div class="col-lg-5">
                                <div class="sw-card sw-empty-state rounded-2xl shadow-sm bg-white p-6 h-100 sw-entrance">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <span class="sw-stat-icon" style="background:var(--sw-sidebar)"><i class="bi bi-cash-stack"></i></span>
                                        <div>
                                            <h3 class="serif fw-bold fs-5 mb-0">Monthly cash flow</h3>
                                            <small class="text-muted">Income, expenses, and net · {{ $now->format('F Y') }}</small>
                                        </div>
                                    </div>
                                    @php
                                        $cashflowMinimum = min(0, $monthlyNet);
                                        $cashflowMaximum = max(0, $income);
                                        $cashflowMaximum = $cashflowMaximum <= $cashflowMinimum
                                            ? $cashflowMinimum + 1
                                            : $cashflowMaximum;
                                        $cashflowTop = 18;
                                        $cashflowBottom = 174;
                                        $cashflowHeight = $cashflowBottom - $cashflowTop;
                                        $cashflowY = fn (float $value): float => $cashflowTop + (($cashflowMaximum - $value) / ($cashflowMaximum - $cashflowMinimum)) * $cashflowHeight;
                                        $cashflowBaseline = $cashflowY(0);
                                        $incomeY = $cashflowY($income);
                                        $netY = $cashflowY($monthlyNet);
                                    @endphp
                                    @if ($income > 0 || $expenses > 0)
                                        <div class="sw-cashflow-waterfall" role="group" aria-label="Monthly cash flow waterfall">
                                            <svg viewBox="0 0 560 214" role="img" aria-label="Income, expenses, and resulting net cash flow with currency scale">
                                                <title>{{ $now->format('F Y') }} cash flow bridge</title>
                                                <desc>Income adds to cash, expenses subtract from income, and the final column shows the net result.</desc>
                                                @for ($tick = 0; $tick <= 4; $tick++)
                                                    @php
                                                        $tickValue = $cashflowMaximum - (($cashflowMaximum - $cashflowMinimum) * $tick / 4);
                                                        $tickY = $cashflowY($tickValue);
                                                        $absoluteTick = abs($tickValue);
                                                        $tickLabel = $absoluteTick >= 1000000
                                                            ? number_format($absoluteTick / 1000000, 1).'m'
                                                            : ($absoluteTick >= 1000 ? number_format($absoluteTick / 1000, 1).'k' : number_format($absoluteTick, 0));
                                                    @endphp
                                                    <line class="sw-cashflow-grid" x1="58" y1="{{ $tickY }}" x2="548" y2="{{ $tickY }}"></line>
                                                    <text class="sw-cashflow-axis" x="50" y="{{ $tickY + 3 }}" text-anchor="end">{{ $tickValue < 0 ? '-' : '' }}₱{{ $tickLabel }}</text>
                                                @endfor
                                                <line class="sw-cashflow-zero" x1="58" y1="{{ $cashflowBaseline }}" x2="548" y2="{{ $cashflowBaseline }}"></line>
                                                <line class="sw-cashflow-connector" x1="183" y1="{{ $incomeY }}" x2="277" y2="{{ $incomeY }}"></line>
                                                <line class="sw-cashflow-connector" x1="323" y1="{{ $netY }}" x2="417" y2="{{ $netY }}"></line>
                                                <g data-tip-title="Income" data-tip-rows="{{ json_encode([['l' => 'Income received', 'v' => '₱'.number_format($income, 2)]]) }}">
                                                    <rect class="sw-cashflow-bar income" x="137" y="{{ min($cashflowBaseline, $incomeY) }}" width="46" height="{{ abs($cashflowBaseline - $incomeY) }}" rx="5">
                                                        <title>Income: ₱{{ number_format($income, 2) }}</title>
                                                    </rect>
                                                    <text class="sw-cashflow-label" x="160" y="198" text-anchor="middle">Income</text>
                                                </g>
                                                <g data-tip-title="Expenses" data-tip-rows="{{ json_encode([['l' => 'Expenses paid', 'v' => '₱'.number_format($expenses, 2)]]) }}">
                                                    <rect class="sw-cashflow-bar expenses" x="277" y="{{ min($incomeY, $netY) }}" width="46" height="{{ abs($incomeY - $netY) }}" rx="5">
                                                        <title>Expenses: ₱{{ number_format($expenses, 2) }}</title>
                                                    </rect>
                                                    <text class="sw-cashflow-label" x="300" y="198" text-anchor="middle">Expenses</text>
                                                </g>
                                                <g data-tip-title="Net cash flow" data-tip-color="#6885c8"
                                                   data-tip-rows="{{ json_encode([
                                                       ['l' => 'Income', 'v' => '₱'.number_format($income, 2)],
                                                       ['l' => 'Expenses', 'v' => '₱'.number_format($expenses, 2)],
                                                       ['l' => 'Net cash flow', 'v' => ($monthlyNet < 0 ? '-' : '').'₱'.number_format(abs($monthlyNet), 2)],
                                                   ]) }}">
                                                    <rect class="sw-cashflow-bar net-{{ $monthlyNet < 0 ? 'negative' : 'positive' }}" x="417" y="{{ min($cashflowBaseline, $netY) }}" width="46" height="{{ abs($cashflowBaseline - $netY) }}" rx="5">
                                                        <title>Net cash flow: {{ $monthlyNet < 0 ? '-' : '' }}₱{{ number_format(abs($monthlyNet), 2) }}</title>
                                                    </rect>
                                                    <circle class="sw-cashflow-mark" cx="440" cy="{{ $netY }}" r="5"></circle>
                                                    <text class="sw-cashflow-label" x="440" y="198" text-anchor="middle">Net</text>
                                                </g>
                                            </svg>
                                        </div>
                                        <div class="sw-waterfall-legend" aria-label="Chart legend">
                                            <span><i></i> Income added</span>
                                            <span class="expense"><i></i> Expenses deducted</span>
                                            <span class="net"><i></i> Net result</span>
                                        </div>
                                    @else
                                        <p class="small text-muted mb-0">No income or expenses recorded this month yet.</p>
                                    @endif
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="sw-card sw-coach rounded-2xl shadow-sm bg-white p-3 h-100 sw-entrance">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sw-stat-icon" style="background:var(--sw-dark)"><i class="bi bi-stars"></i></span>
                                        <div class="flex-grow-1 lh-sm">
                                            <h3 class="serif fs-5 mb-0">SpendWise AI Coach</h3>
                                            <small class="text-muted" style="font-size:9px">A thoughtful look at this month so far</small>
                                        </div>
                                        <span class="badge badge-insight">Based on your data</span>
                                    </div>
                                    <hr style="border-color:#DDD5BF">
                                    <h4 class="sw-coach-title serif fw-bold fs-5 mb-2">{{ $coachInsight['title'] }}</h4>
                                    <p class="sw-coach-message mb-3">{{ $coachInsight['message'] }}</p>
                                    @if (! empty($habits['lead']))
                                        @php $lead = $habits['lead']; @endphp
                                        <div class="sw-habit sw-habit-{{ $lead['tone'] }} rounded-2 px-3 py-2 mb-2" data-habit="{{ $lead['type'] }}">
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <span class="badge badge-insight">Your pattern</span>
                                                <strong class="small">{{ $lead['title'] }}</strong>
                                            </div>
                                            <p class="mb-2" style="font-size:11px">{{ $lead['message'] }}</p>
                                            @if ($lead['chart']['kind'] === 'bars')
                                                <div class="sw-habit-bars" role="img" aria-label="Spending by weekday">
                                                    @foreach ($lead['chart']['rows'] as $row)
                                                        <div class="sw-habit-bar-col" data-tip-title="{{ $row['label'] }}" data-tip-rows="{{ json_encode([['l' => 'Spent', 'v' => '₱'.number_format($row['value'], 2)]]) }}">
                                                            <div class="sw-habit-bar {{ $row['highlight'] ? 'on' : '' }}" style="height: {{ max(4, $row['percent']) }}%"></div>
                                                            <span>{{ $row['label'] }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @elseif ($lead['chart']['kind'] === 'compare')
                                                @php $peak = max(array_column($lead['chart']['rows'], 'value')) ?: 1; @endphp
                                                @foreach ($lead['chart']['rows'] as $row)
                                                    <div class="d-flex align-items-center gap-2 mb-1" style="font-size:10px">
                                                        <span style="width:62px">{{ $row['label'] }}</span>
                                                        <div class="flex-grow-1 sw-habit-track"><div class="sw-habit-fill {{ $loop->last ? 'on' : '' }}" style="width: {{ round($row['value'] / $peak * 100) }}%"></div></div>
                                                        <strong>₱{{ number_format($row['value'], 2) }}</strong>
                                                    </div>
                                                @endforeach
                                            @elseif ($lead['chart']['kind'] === 'dots')
                                                <div class="d-flex gap-1" role="img" aria-label="{{ $lead['chart']['filled'] }} of {{ $lead['chart']['total'] }} days recorded">
                                                    @for ($i = 0; $i < $lead['chart']['total']; $i++)
                                                        <span class="sw-habit-dot {{ $i < $lead['chart']['filled'] ? 'on' : '' }}"></span>
                                                    @endfor
                                                </div>
                                            @endif
                                        </div>
                                        @foreach (collect($habits['signals'])->skip(1)->take(2) as $other)
                                            <div class="small text-muted mb-1" style="font-size:10px">• {{ $other['title'] }}: {{ $other['message'] }}</div>
                                        @endforeach
                                    @endif
                                    @if ($coachInsight['category'])
                                        <div class="sw-coach-focus rounded-2 px-3 py-2 mb-2">
                                            <div class="text-muted" style="font-size:9px">Largest recorded expense category</div>
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <strong class="small">{{ $coachInsight['category']['name'] }}</strong>
                                                <strong class="small text-nowrap">₱{{ number_format($coachInsight['category']['spent'], 2) }}</strong>
                                            </div>
                                            <small class="text-muted" style="font-size:9px">{{ $coachInsight['category']['percentage'] }}% of recorded expenses this month</small>
                                        </div>
                                    @endif
                                    <small class="text-muted d-block" style="font-size:9px">
                                        Guidance uses recorded transactions only. Keep essentials covered and choose what feels manageable.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ============ RIGHT COLUMN ============ --}}
                    <aside class="col-xl-3 sw-right ps-xl-4">

                        {{-- Calendar --}}
                        <div class="sw-card sw-calendar-card rounded-2xl shadow-sm bg-white p-3 mb-3 sw-entrance">
                            <div class="text-center text-white rounded py-1" style="background:var(--sw-dark); font-size:9px">{{ $now->format('F Y') }}</div>
                            <div class="sw-cal mt-2">
                                <span class="fw-medium">{{ $now->format('m') }}</span>
                                @foreach (['Mo','Tu','We','Th','Fr','Sa','Su'] as $d)
                                    <span class="head">{{ $d }}</span>
                                @endforeach

                                @for ($w = 0; $w < $weeks; $w++)
                                    <span class="wk">{{ $calendarStart->copy()->addWeeks($w)->isoWeek() }}</span>
                                    @for ($d = 0; $d < 7; $d++)
                                        @php $day = $w * 7 + $d - $offset + 1; @endphp
                                        @if ($day >= 1 && $day <= $daysInMonth)
                                            <span class="day {{ $day === $now->day ? 'today' : ($d >= 5 ? 'weekend' : '') }}"
                                                @if ($day === $now->day) aria-current="date" data-date="{{ $now->toDateString() }}" @endif>{{ $day }}</span>
                                        @else
                                            <span></span>
                                        @endif
                                    @endfor
                                @endfor
                            </div>
                        </div>

                        {{-- Quick actions --}}
                        <div class="sw-card rounded-2xl shadow-sm bg-white mb-3 sw-entrance">
                            <h3 class="serif fw-semibold fs-5">Quick Actions</h3>
                            <div class="d-grid gap-2 mt-2">
                                <button type="button" data-bs-toggle="modal" data-bs-target="#addTransactionModal"
                                        class="btn btn-sw-dark d-flex align-items-center justify-content-center gap-2 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                                    <i class="bi bi-plus-lg"></i> Add Transaction
                                </button>
                                <a href="{{ Route::has('budgets.index') ? route('budgets.index') : '#' }}"
                                   class="btn btn-sw-light d-flex align-items-center gap-3 text-start transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                                    <i class="bi bi-bullseye fs-5"></i> Set Budget
                                </a>
                                <a href="{{ Route::has('categories.index') ? route('categories.index') : '#' }}"
                                   class="btn btn-sw-light text-center transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                                    Categories
                                </a>
                            </div>
                        </div>

                        {{-- Recent transactions --}}
                        <div class="sw-card rounded-2xl shadow-sm bg-white sw-entrance">
                            <div class="d-flex justify-content-between align-items-center">
                                <h3 class="serif fw-semibold fs-5 mb-0">Recent transactions</h3>
                                @if (Route::has('transactions.index'))
                                    <a href="{{ route('transactions.page') }}" class="text-dark text-decoration-none small">View all</a>
                                @endif
                            </div>
                            <div class="mt-2">
                                @forelse ($recentTransactions as $transaction)
                                    <div class="sw-transaction-row d-flex justify-content-between align-items-center gap-2 py-2">
                                        <div class="sw-transaction-description">
                                            <div class="small fw-medium text-truncate">{{ $transaction->description ?: ($transaction->category?->name ?? 'Transaction') }}</div>
                                            <div class="text-muted" style="font-size:10px">{{ $transaction->date?->format('M j, Y') }}</div>
                                        </div>
                                        <span class="small fw-semibold text-nowrap {{ $transaction->type === 'income' ? 'text-success' : '' }}">
                                            {{ $transaction->type === 'income' ? '+' : '−' }}₱{{ number_format((float) $transaction->amount, 2) }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="small text-muted mt-3 mb-0">Your transactions will appear here when you add them.</p>
                                @endforelse
                            </div>
                        </div>
                    </aside>
</div>

@include('transactions.partials.add-modal', ['returnToDashboard' => true])
@endsection