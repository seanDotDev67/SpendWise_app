@extends('layouts.app')
@section('title', 'Reports')

@push('styles')
<style>
    /* Sizing follows the Categories page (--u scale) */
    .sw-reports {
        --u: max(min(1vw, 1.547vh), 5px);
        --report-ink: #2F4A3A;
        --report-muted: #78847d;
        --report-border: rgba(47, 74, 58, .12);
        --cat-green: #3b4a3c;
        --cat-ink: #47564a;
        color: var(--report-ink);
        padding: calc(var(--u) * 1.7) 0 calc(var(--u) * 3.5) 0;
    }

    /* AI panel widened (292px -> 350px) so it isn't cramped after zoom */
    .reports-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 350px;
        align-items: start;
        gap: 16px;
    }

    .report-main { min-width: 0; }
    .report-heading, .report-card-heading, .report-ai-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .report-heading {
        align-items: flex-start;
        margin-bottom: calc(var(--u) * 1.6);
    }

    /* Title: same serif + size as Categories */
    .report-heading h1 {
        margin: 0;
        font-family: 'Cormorant Garamond', serif;
        font-weight: 600;
        font-size: calc(var(--u) * 2.65);
        line-height: 1.05;
        letter-spacing: 0;
        color: var(--cat-green);
    }
    .report-heading p {
        margin: calc(var(--u) * .4) 0 0;
        color: var(--cat-ink);
        font-size: calc(var(--u) * 1.01);
    }
    .report-card-subtitle {
        margin: 0;
        color: var(--report-muted);
        font-size: 11px;
    }
    .report-date-form {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: 7px;
        padding: 8px;
        background: rgba(250, 250, 248, .78);
        border: 1px solid var(--report-border);
        border-radius: 10px;
    }
    .report-date-form label {
        display: grid;
        gap: 3px;
        color: var(--report-muted);
        font-size: 9px;
    }
    .report-date-form input {
        width: 125px;
        min-height: 32px;
        padding: 4px 7px;
        border: 1px solid var(--report-border);
        border-radius: 6px;
        background: #fff;
        color: var(--report-ink);
        font: inherit;
        font-size: 10px;
    }
    .report-date-form button {
        min-height: 32px;
        padding: 5px 10px;
        border: 0;
        border-radius: 6px;
        background: var(--report-ink);
        color: #fff;
        font: inherit;
        font-size: 10px;
        font-weight: 600;
    }
    .report-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .report-stat, .report-card, .report-ai-panel {
        min-width: 0;
        border: 1px solid var(--report-border);
        border-radius: 12px;
        background: rgba(250, 250, 248, .88);
        box-shadow: 0 2px 7px rgba(47, 74, 58, .06);
    }
    .report-stat { padding: 12px; }
    .report-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        color: var(--report-muted);
        font-size: 10px;
    }
    .report-stat-icon {
        display: grid;
        width: 27px;
        height: 27px;
        flex: 0 0 27px;
        place-items: center;
        border-radius: 50%;
        background: #e5eee2;
        color: #2f704f;
        font-size: 12px;
    }
    .report-stat-value {
        margin-top: 6px;
        overflow-wrap: anywhere;
        font-size: clamp(15px, 1.6vw, 20px);
        font-weight: 700;
        letter-spacing: -.4px;
    }
    .report-stat-note { color: var(--report-muted); font-size: 9px; }
    .report-card { padding: 14px; }
    .report-card h2 {
        margin: 0;
        font-family: 'Cormorant Garamond', serif;
        font-size: calc(var(--u) * 1.5);
        font-weight: 600;
        letter-spacing: 0;
        color: var(--cat-green);
    }
    .report-card-subtitle { margin-top: 2px; }
    .report-chart-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr);
        gap: 12px;
        margin-bottom: 12px;
    }
    .income-color { background: #24835e; }
    .expense-color { background: #e47782; }
    .net-color { background: #536fbd; }
    .report-chart-empty {
        display: grid;
        min-height: 145px;
        place-items: center;
        color: var(--report-muted);
        font-size: 11px;
        text-align: center;
    }
    .report-category-chart {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-top: 12px;
    }
    .report-donut {
        position: relative;
        width: clamp(95px, 10vw, 120px);
        height: clamp(95px, 10vw, 120px);
        flex: 0 0 auto;
        border-radius: 50%;
    }
    .report-donut-hole {
        position: absolute;
        inset: 25%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #fafaf8;
        text-align: center;
    }
    .report-donut-hole strong { font-size: 11px; }
    .report-donut-hole span { color: var(--report-muted); font-size: 8px; }
    .report-category-legend {
        display: grid;
        min-width: 0;
        flex: 1;
        gap: 7px;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .report-category-legend li {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 6px;
        font-size: 9px;
    }
    .report-category-legend .report-category-name {
        min-width: 0;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .report-category-legend .report-category-percent { color: var(--report-muted); }
    .report-category-legend .report-category-amount { color: var(--report-ink); font-weight: 600; white-space: nowrap; }
    .report-category-swatch {
        width: 8px;
        height: 8px;
        flex: 0 0 8px;
        border-radius: 50%;
    }
    .report-cf-widget { margin-top: 12px; }
    .report-cf-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
    .report-cf-total { min-width: 0; padding: 9px 11px; border: 1px solid var(--report-border); border-radius: 9px; background: rgba(47, 74, 58, .035); }
    .report-cf-total span { display: block; color: var(--report-muted); font-size: 9px; }
    .report-cf-total strong { display: block; margin-top: 3px; overflow-wrap: anywhere; font-size: 13px; font-variant-numeric: tabular-nums; }
    .report-cf-total.income strong, .report-cf-total.net.positive strong { color: #24835e; }
    .report-cf-total.expenses strong, .report-cf-total.net.negative strong { color: #c85e6b; }
    .report-cf-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-top: 14px; }
    .report-cf-toolbar p { margin: 0; color: var(--report-muted); font-size: 10px; }
    .report-cf-ranges { display: inline-flex; gap: 3px; padding: 3px; border: 1px solid var(--report-border); border-radius: 9px; background: rgba(47, 74, 58, .035); }
    .report-cf-ranges button { min-width: 38px; padding: 5px 8px; border: 0; border-radius: 6px; background: transparent; color: var(--report-muted); font: inherit; font-size: 9px; font-weight: 600; cursor: pointer; }
    .report-cf-ranges button[aria-pressed="true"] { background: #2f704f; color: #fff; box-shadow: 0 1px 3px rgba(47, 74, 58, .18); }
    .report-cf-ranges button:disabled { opacity: .38; cursor: not-allowed; }
    .report-cf-ranges button:focus-visible { outline: 2px solid #2f704f; outline-offset: 2px; }
    .report-cf-viewport { overflow-x: auto; margin-top: 6px; scrollbar-color: rgba(47, 74, 58, .25) transparent; }
    .report-cf-viewport svg { display: block; width: 100%; background: transparent; }
    .report-cf-empty { min-height: 300px; display: grid; place-items: center; padding: 24px; color: var(--report-muted); text-align: center; font-size: 12px; }
    .report-cf-loading { min-height: 270px; display: grid; place-items: center; color: var(--report-muted); font-size: 11px; }
    .report-cf-grid, .report-cf-xgrid, .report-cf-volume-grid { stroke: rgba(47, 74, 58, .1); stroke-width: 1; }
    .report-cf-xgrid { stroke: rgba(47, 74, 58, .07); stroke-dasharray: 2 5; }
    .report-cf-zero { stroke: rgba(47, 74, 58, .3); stroke-width: 1.3; }
    .report-cf-volume-bg { fill: rgba(47, 74, 58, .025); }
    .report-cf-axis, .report-cf-month, .report-cf-year, .report-cf-axis-title,
    .report-cf-volume-title, .report-cf-volume-axis { fill: var(--report-muted); font-family: Inter, sans-serif; font-size: 10px; }
    .report-cf-axis { font-size: 9px; font-variant-numeric: tabular-nums; }
    .report-cf-axis-title, .report-cf-volume-title { fill: var(--report-ink); font-size: 9px; font-weight: 600; letter-spacing: .06em; }
    .report-cf-volume-axis { font-size: 8px; }
    .report-cf-month { fill: var(--report-ink); font-size: 10px; font-weight: 600; }
    .report-cf-year { font-size: 9px; }
    .report-cf-area { stroke: none; }
    .report-cf-area.positive { fill: rgba(47, 112, 79, .12); }
    .report-cf-area.negative { fill: rgba(223, 117, 128, .15); }
    .report-cf-line { fill: none; stroke-linecap: round; stroke-linejoin: round; }
    .report-cf-line-income { stroke: #24835e; stroke-width: 2.5; }
    .report-cf-line-expenses { stroke: #c85e6b; stroke-width: 2.5; stroke-dasharray: 7 4; }
    .report-cf-line-net { stroke: #2f4a3a; stroke-width: 3.5; }
    .report-cf-line-net.negative { stroke: #c85e6b; }
    .report-cf-point { stroke: #fff; stroke-width: 1.7; }
    .report-cf-point.income { fill: #24835e; }
    .report-cf-point.expenses { fill: #c85e6b; }
    .report-cf-point.net { fill: #2f4a3a; stroke-width: 2; }
    .report-cf-point.net.negative { fill: #c85e6b; }
    .report-cf-point.active { transform: scale(1.25); transform-box: fill-box; transform-origin: center; }
    .report-cf-volume-bar.income { fill: #24835e; }
    .report-cf-volume-bar.expenses { fill: #c85e6b; }
    .report-cf-crosshair { pointer-events: none; }
    .report-cf-crosshair-v { stroke: rgba(47, 74, 58, .55); stroke-width: 1; stroke-dasharray: 3 4; }
    .report-cf-crosshair-h { stroke: rgba(47, 74, 58, .35); stroke-width: 1; stroke-dasharray: 3 4; }
    .report-cf-hit { fill: transparent; cursor: crosshair; }
    .report-cf-hit:focus-visible { outline: none; stroke: #2f704f; stroke-width: 1.5; stroke-dasharray: 3 3; }
    .report-cf-legend { display: flex; flex-wrap: wrap; gap: 15px; margin: 6px 0 0; color: var(--report-muted); font-size: 10px; }
    .report-cf-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .report-cf-legend i { width: 17px; height: 3px; border-radius: 3px; background: #24835e; }
    .report-cf-legend i.expenses { height: 0; border-top: 2px dashed #c85e6b; background: transparent; }
    .report-cf-legend i.net { height: 0; border-top: 3px solid #2f4a3a; background: transparent; }
    .report-cf-noscript { color: var(--report-muted); font-size: 10px; }
    .report-month-chart {
        overflow-x: auto;
        margin-top: 12px;
        scrollbar-color: rgba(47, 74, 58, .25) transparent;
    }
    .report-month-chart svg { display: block; width: 100%; overflow: visible; }
    .report-month-grid { stroke: rgba(47, 74, 58, .12); stroke-width: 1; }
    .report-month-axis, .report-month-label, .report-month-year { fill: var(--report-muted); font-family: Inter, sans-serif; }
    .report-month-axis { font-size: 10px; }
    .report-month-label { fill: var(--report-ink); font-size: 10px; font-weight: 600; }
    .report-month-year { font-size: 9px; }
    .report-month-bar { stroke: none; }
    .report-month-bar.income { fill: #24835e; }
    .report-month-bar.expenses { fill: #df7580; }
    .report-month-legend { display: flex; flex-wrap: wrap; gap: 12px; margin: 8px 0 0 58px; color: var(--report-muted); font-size: 10px; }
    .report-month-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .report-month-legend i { width: 9px; height: 9px; border-radius: 3px; background: #24835e; }
    .report-month-legend span:nth-child(2) i { background: #df7580; }
    .report-month-legend .net-color { border-radius: 50%; background: #536fbd; }
    .report-top-list { display: grid; gap: 10px; margin-top: 12px; }
    .report-top-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 5px 8px; font-size: 10px; }
    .report-top-name { overflow: hidden; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
    .report-top-rank { display: inline-grid; width: 20px; height: 20px; margin-right: 6px; place-items: center; border-radius: 50%; background: rgba(47, 74, 58, .08); color: var(--report-muted); font-size: 9px; }
    .report-top-amount { color: var(--report-muted); }
    .report-top-track { grid-column: 1 / -1; height: 5px; overflow: hidden; border-radius: 999px; background: #e8e8df; }
    .report-top-fill { height: 100%; border-radius: inherit; }
    .report-recent { margin-top: 12px; }
    .report-recent-heading { margin-bottom: 8px; }
    .report-goal-figures { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 8px; margin-top: 14px; }
    .report-goal-figures strong { font-size: 22px; }
    .report-goal-figures span { color: var(--report-muted); font-size: 11px; }
    .report-goal-track { height: 10px; margin-top: 10px; }
    .report-goal-note { margin: 12px 0 0; color: var(--report-muted); font-size: 11px; line-height: 1.5; }
    .report-goal-item + .report-goal-item { margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--report-border); }
    .report-recent-link { color: var(--report-ink); font-size: 10px; text-decoration: none; }
    .report-recent-link:hover { text-decoration: underline; }
    .report-table-wrap { overflow-x: auto; }
    .report-table { width: 100%; border-collapse: collapse; font-size: 10px; }
    .report-table th { padding: 7px 6px; color: var(--report-muted); font-size: 9px; font-weight: 500; text-align: left; }
    .report-table td { padding: 8px 6px; border-top: 1px solid var(--report-border); white-space: nowrap; }
    .report-table .report-amount { text-align: right; font-weight: 600; }
    .report-type-pill { display: inline-block; padding: 3px 7px; border-radius: 999px; background: #e5f2e9; color: #24744f; font-size: 8px; }
    .report-type-pill.expense { background: #fff0ef; color: #c6535f; }
    .report-empty { padding: 22px 10px; color: var(--report-muted); font-size: 11px; text-align: center; }

    .report-ai-panel { position: sticky; top: 12px; overflow: hidden; }
    .report-ai-heading { padding: 12px; background: #e9eee5; }
    .report-ai-title { display: flex; align-items: center; gap: 9px; }
    .report-ai-actions { display: flex; align-items: center; gap: 5px; }
    .report-ai-new {
        padding: 5px 8px;
        border: 1px solid var(--report-border);
        border-radius: 7px;
        background: #fff;
        color: var(--report-ink);
        font: inherit;
        font-size: 9px;
    }
    .report-ai-mark {
        display: grid;
        width: 32px;
        height: 32px;
        place-items: center;
        border-radius: 10px;
        background: #2f704f;
        color: #fff;
    }
    .report-ai-title h2 { margin: 0; font-size: 13px; font-weight: 700; font-family: inherit; color: var(--report-ink); }
    .report-ai-title p { margin: 2px 0 0; color: var(--report-muted); font-size: 9px; }
    .report-ai-collapse {
        display: none;
        border: 0;
        background: transparent;
        color: var(--report-ink);
    }
    .report-ai-body { padding: 11px; }
    .report-ai-welcome, .report-chat-bubble {
        border: 1px solid var(--report-border);
        border-radius: 11px;
        background: #fff;
        padding: 10px;
        font-size: 10px;
        line-height: 1.55;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }
    .report-ai-welcome strong { display: block; margin-bottom: 3px; }
    .report-ai-section-label { margin: 12px 0 6px; font-size: 9px; font-weight: 700; }
    .report-ai-suggestions { display: grid; gap: 5px; }
    .report-ai-suggestions[hidden] { display: none; }
    .report-ai-suggestion {
        padding: 7px 9px;
        border: 1px solid var(--report-border);
        border-radius: 999px;
        background: #fff;
        color: var(--report-ink);
        font: inherit;
        font-size: 9px;
        text-align: left;
    }
    .report-ai-suggestion:hover { background: #eef3eb; }
    .report-chat-log {
        display: grid;
        max-height: 240px;
        gap: 7px;
        overflow-y: auto;
        margin: 10px 0;
    }
    .report-chat-bubble { max-width: 96%; }
    .report-chat-bubble.md { white-space: normal; }
    .report-chat-bubble.md p { margin: 0; }
    .report-chat-bubble.md p + p, .report-chat-bubble.md p + ul, .report-chat-bubble.md p + ol,
    .report-chat-bubble.md ul + p, .report-chat-bubble.md ol + p { margin-top: 8px; }
    .report-chat-bubble.md ul, .report-chat-bubble.md ol { margin: 6px 0 0; padding-left: 20px; }
    .report-chat-bubble.md li + li { margin-top: 3px; }
    .report-chat-bubble.md code { padding: 1px 5px; border-radius: 5px; background: rgba(47, 112, 79, 0.12); font-size: 0.92em; }
    .report-chat-bubble.user { justify-self: end; border-color: #2f704f; background: #2f704f; color: #fff; }
    .report-chat-bubble.error { border-color: #e47782; color: #a53e49; }
    .report-chat-loading { color: var(--report-muted); font-size: 9px; }
    .report-chat-form { display: flex; gap: 6px; }
    .report-chat-form input {
        min-width: 0;
        min-height: 38px;
        flex: 1;
        padding: 8px 10px;
        border: 1px solid var(--report-border);
        border-radius: 8px;
        font: inherit;
        font-size: 10px;
    }
    .report-chat-form button {
        width: 38px;
        border: 0;
        border-radius: 8px;
        background: #2f704f;
        color: #fff;
    }
    .report-ai-note { margin: 9px 0 0; color: var(--report-muted); font-size: 8px; line-height: 1.45; }
    .report-ai-config-warning { margin: 8px 0 0; color: #a53e49; font-size: 9px; line-height: 1.45; }
    .report-focus { grid-column: 1 / -1; background: #f3f0e5; }

    @media (max-width: 1199.98px) {
        .reports-layout { grid-template-columns: minmax(0, 1fr); }
        .report-ai-panel { position: static; }
        .report-ai-collapse { display: inline-grid; width: 30px; height: 30px; place-items: center; }
        .report-ai-panel.collapsed .report-ai-body { display: none; }
        .report-ai-panel.collapsed .report-ai-collapse i { transform: rotate(180deg); }
    }
    @media (max-width: 760px) {
        .sw-reports { padding-inline: 0; }
        .report-heading { align-items: flex-start; flex-direction: column; }
        .report-heading h1 { font-size: 30px; }
        .report-heading p { font-size: 13px; }
        .report-date-form { width: 100%; }
        .report-date-form label { flex: 1; }
        .report-date-form input { width: 100%; }
        .report-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .report-chart-grid { grid-template-columns: minmax(0, 1fr); }
        .report-category-chart { justify-content: flex-start; }
        .report-category-legend { max-height: 200px; overflow-y: auto; }
        .report-month-legend { margin-left: 0; }
        .report-cf-legend { margin-left: 0; }
        .report-cf-summary { gap: 5px; }
        .report-cf-total { padding: 8px; }
        .report-cf-total strong { font-size: 11px; }
    }

    /* ===== Bigger content (same layout, readable size like Categories) ===== */
    .report-summary-grid,
    .report-chart-grid {
        zoom: 1.3;
    }

    .report-ai-panel {
        zoom: 1.2;
    }

    @media (max-width: 1199.98px) {
        .report-summary-grid,
        .report-chart-grid { zoom: 1.15; }
        .report-ai-panel { zoom: 1.1; }
    }

    @media (max-width: 760px) {
        .report-summary-grid,
        .report-chart-grid,
        .report-ai-panel { zoom: 1; }
    }
</style>
@endpush

@section('content')
<div class="sw-reports">
    <div class="reports-layout">
        <main class="report-main">
            <div class="report-heading">
                <div>
                    <h1>Reports</h1>
                    <p>Understand your income, spending, and cash flow.</p>
                </div>
                <form class="report-date-form" method="GET" action="{{ route('reports.index') }}">
                    <label>
                        From
                        <input type="date" name="start_date" value="{{ $startDate }}" required>
                    </label>
                    <label>
                        To
                        <input type="date" name="end_date" value="{{ $endDate }}" required>
                    </label>
                    <button type="submit"><i class="bi bi-calendar-check" aria-hidden="true"></i> Apply</button>
                </form>
            </div>

            <section class="report-summary-grid" aria-label="Financial summary">
                @foreach ([
                    ['Total Income', $report['income'], 'bi-arrow-down-left', '#24835e'],
                    ['Total Expenses', $report['expenses'], 'bi-arrow-up-right', '#df7580'],
                    ['Net Cash Flow', $report['net'], 'bi-wallet2', '#7283d1'],
                ] as [$label, $amount, $icon, $color])
                    <article class="report-stat">
                        <div class="report-stat-top">
                            <span>{{ $label }}</span>
                            <span class="report-stat-icon" style="background: {{ $color }}18; color: {{ $color }}">
                                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                            </span>
                        </div>
                        <div class="report-stat-value">₱{{ number_format($amount, 2) }}</div>
                        <div class="report-stat-note">Selected date range</div>
                    </article>
                @endforeach
                <article class="report-stat">
                    <div class="report-stat-top">
                        <span>Total Transactions</span>
                        <span class="report-stat-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                    </div>
                    <div class="report-stat-value">{{ number_format($report['transactionCount']) }}</div>
                    <div class="report-stat-note">Selected date range</div>
                </article>
            </section>

            <div class="report-chart-grid">
                <section class="report-card" aria-labelledby="income-expenses-title">
                    <div class="report-card-heading">
                        <div>
                            <h2 id="income-expenses-title">Income vs. Expenses</h2>
                            <p class="report-card-subtitle">Monthly totals in the selected range · amounts in Philippine pesos</p>
                        </div>
                    </div>
                    @if ($report['transactionCount'] === 0)
                        <div class="report-chart-empty">No transactions recorded in this date range.</div>
                    @else
                        <x-report-income-expense-chart :months="$report['monthly']" />
                    @endif
                </section>

                <section class="report-card" aria-labelledby="category-chart-title">
                    <div class="report-card-heading">
                        <div>
                            <h2 id="category-chart-title">Expenses by Category</h2>
                            <p class="report-card-subtitle">Share of recorded expenses</p>
                        </div>
                    </div>
                    @if ($report['categories']->isEmpty())
                        <div class="report-chart-empty">No expenses recorded in this date range.</div>
                    @else
                        <div class="report-category-chart">
                            <div class="report-donut" role="img" aria-label="Expense share by category"
                                 style="background: {{ $report['categoryGradient'] }}"
                                 data-hl-group="cat"
                                 data-donut="{{ json_encode($report['categories']->map(fn ($c) => ['n' => $c['name'], 'v' => (float) $c['spent'], 'a' => '₱'.number_format($c['spent'], 2), 'p' => $c['percentage'], 'c' => $c['color']])->values()) }}">
                                <div class="report-donut-hole">
                                    <strong>₱{{ number_format($report['expenses'], 2) }}</strong>
                                    <span>Total expenses</span>
                                </div>
                            </div>
                            <ul class="report-category-legend">
                                @foreach ($report['categories'] as $category)
                                    <li data-hl="cat:{{ $loop->index }}">
                                        <span class="report-category-swatch" style="background: {{ $category['color'] }}"></span>
                                        <span class="report-category-name">{{ $category['name'] }}</span>
                                        <span class="report-category-percent">{{ $category['percentage'] }}%</span>
                                        <span class="report-category-amount">₱{{ number_format($category['spent'], 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                <section class="report-card" aria-labelledby="monthly-trend-title">
                    <div class="report-card-heading">
                        <div>
                            <h2 id="monthly-trend-title">Monthly Cash Flow</h2>
                            <p class="report-card-subtitle">Income, expenses and net cash flow by month · hover or focus a month for exact amounts</p>
                        </div>
                    </div>
                    @if ($report['transactionCount'] === 0)
                        <div class="report-chart-empty">No monthly trend is available until transactions are recorded.</div>
                    @else
                        <x-report-monthly-cashflow-chart :months="$report['monthly']" />
                    @endif
                </section>

                <section class="report-card" aria-labelledby="top-categories-title">
                    <div class="report-card-heading">
                        <div>
                            <h2 id="top-categories-title">Top Spending Categories</h2>
                            <p class="report-card-subtitle">Ranked by actual expenses</p>
                        </div>
                    </div>
                    @if ($report['topCategories']->isEmpty())
                        <div class="report-chart-empty">Your spending categories will appear here after you record expenses.</div>
                    @else
                        <div class="report-top-list">
                            @foreach ($report['topCategories'] as $category)
                                <div class="report-top-item" data-tip-title="{{ $category['name'] }}" data-tip-color="{{ $category['color'] }}"
                                     data-tip-rows="{{ json_encode([['l' => 'Spent', 'v' => '₱'.number_format($category['spent'], 2)], ['l' => 'Share of expenses', 'v' => $category['percentage'].'%']]) }}">
                                    <span class="report-top-name"><span class="report-top-rank">{{ $loop->iteration }}</span>{{ $category['name'] }}</span>
                                    <span class="report-top-amount">₱{{ number_format($category['spent'], 2) }} · {{ $category['percentage'] }}%</span>
                                    <div class="report-top-track">
                                        <div class="report-top-fill" style="width: {{ min(100, $category['percentage']) }}%; background: {{ $category['color'] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="report-card report-recent" aria-labelledby="recent-transactions-title">
                    <div class="report-card-heading report-recent-heading">
                        <div>
                            <h2 id="recent-transactions-title">Recent Transactions</h2>
                            <p class="report-card-subtitle">Latest activity in this date range</p>
                        </div>
                        <a class="report-recent-link" href="{{ route('transactions.page') }}">View all transactions <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                    @if ($report['recentTransactions']->isEmpty())
                        <div class="report-empty">No transactions recorded in this date range.</div>
                    @else
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr><th>Date</th><th>Description</th><th>Category</th><th>Type</th><th class="text-end">Amount</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($report['recentTransactions'] as $transaction)
                                        <tr>
                                            <td>{{ $transaction->date->format('M j, Y') }}</td>
                                            <td>{{ $transaction->description ?: 'Transaction' }}</td>
                                            <td>{{ $transaction->category?->name ?? 'Uncategorized' }}</td>
                                            <td><span class="report-type-pill {{ $transaction->type }}">{{ ucfirst($transaction->type) }}</span></td>
                                            <td class="report-amount">₱{{ number_format((float) $transaction->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <section class="report-card report-recent report-goal" aria-labelledby="savings-goals-title">
                    <div class="report-card-heading">
                        <div>
                            <h2 id="savings-goals-title">Savings Goals</h2>
                            <p class="report-card-subtitle">Progress from the goals you set in Budgets</p>
                        </div>
                        <span class="report-stat-icon"><i class="bi bi-bullseye" aria-hidden="true"></i></span>
                    </div>
                    @forelse ($goals as $goal)
                        @php
                            $goalPercent = min(100, (int) round($goal->saved / $goal->target * 100));
                            $goalRemaining = max(0, $goal->target - $goal->saved);
                        @endphp
                        <div class="report-goal-item">
                            <div class="report-card-heading">
                                <strong>{{ $goal->name }}</strong>
                                <span>{{ $goalPercent }}%</span>
                            </div>
                            <div class="report-goal-figures">
                                <strong>₱{{ number_format($goal->saved, 2) }}</strong>
                                <span>of ₱{{ number_format($goal->target, 2) }}</span>
                            </div>
                            <div class="report-top-track report-goal-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $goalPercent }}" aria-label="{{ $goal->name }} savings goal progress">
                                <div class="report-top-fill" style="width: {{ $goalPercent }}%; background: {{ $goalPercent >= 100 ? '#2F704F' : '#C49A54' }}"></div>
                            </div>
                            <p class="report-goal-note">
                                @if ($goalPercent >= 100)
                                    Goal reached — you’ve saved ₱{{ number_format($goal->saved, 2) }}.
                                @else
                                    ₱{{ number_format($goalRemaining, 2) }} left to reach this goal.
                                    @if ($goal->deadline)
                                        Deadline: {{ $goal->deadline->format('M j, Y') }}.
                                    @endif
                                @endif
                            </p>
                        </div>
                    @empty
                        <div class="report-chart-empty">
                            No savings goals yet. <a class="report-recent-link" href="{{ route('budgets.index') }}">Create one in Budgets</a>.
                        </div>
                    @endforelse
                </section>

                <section class="report-card report-focus" aria-label="Report date range">
                    <div class="d-flex align-items-center gap-2">
                        <span class="report-stat-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                        <div>
                            <strong style="font-size: 10px">Showing records from {{ \Carbon\Carbon::parse($startDate)->format('M j, Y') }} to {{ \Carbon\Carbon::parse($endDate)->format('M j, Y') }}</strong>
                            <div class="report-stat-note">All amounts and insights are calculated from your own saved transactions.</div>
                        </div>
                    </div>
                </section>
            </div>
            </main>

            @php
                $assistantFirstName = preg_split('/\s+/', trim(auth()->user()->name))[0] ?: 'there';
                $assistantGreeting = match (true) {
                    now()->hour < 12 => 'Good morning',
                    now()->hour < 18 => 'Good afternoon',
                    default => 'Good evening',
                };
            @endphp

            <aside class="report-ai-panel" id="reportAiPanel">
                <div class="report-ai-heading">
                    <div class="report-ai-title">
                        <span class="report-ai-mark"><i class="bi bi-stars" aria-hidden="true"></i></span>
                        <div>
                            <h2>SpendWise AI</h2>
                            <p>Ask me anything — finance or otherwise</p>
                        </div>
                    </div>
                    <div class="report-ai-actions">
                        <button class="report-ai-new" id="reportAiNew" type="button">New chat</button>
                        <button class="report-ai-collapse" id="reportAiCollapse" type="button"
                                aria-expanded="true" aria-controls="reportAiBody" aria-label="Collapse assistant">
                            <i class="bi bi-chevron-up" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="report-ai-body" id="reportAiBody">
                    <div class="report-ai-welcome">
                        <strong>{{ $assistantGreeting }}, {{ $assistantFirstName }}! 👋</strong>
                        I can help with everyday questions, learning, coding, or your finances. When you ask about your finances, I’ll use your saved records for the selected date range.
                    </div>
                    <div class="report-ai-section-label">Try asking me:</div>
                    <div class="report-ai-suggestions">
                        @foreach ([
                            'Where does most of my money go?',
                            'Show my expenses for the last six months.',
                            'Compare my income and expenses.',
                            'Show my daily spending trend.',
                            'What happens if I reduce my shopping expenses by 15%?',
                            'How can I reduce my expenses?',
                            'Am I staying within my budgets?',
                            'Compare my spending this month and last month.',
                            'Help me create a savings plan.',
                            'Explain compound interest.',
                            'Can you help me with a programming question?',
                        ] as $suggestion)
                            <button class="report-ai-suggestion" type="button">{{ $suggestion }}</button>
                        @endforeach
                    </div>
                    <div class="report-chat-log" id="reportChatLog" role="log" aria-live="polite">
                        @forelse ($assistantHistory as $message)
                            @if (in_array($message['role'] ?? '', ['user', 'assistant'], true) && is_string($message['content'] ?? null))
                                <div class="report-chat-bubble {{ $message['role'] }}" @if (is_array($message['insight'] ?? null)) data-insight="{{ json_encode($message['insight']) }}" @endif>{{ $message['content'] }}</div>
                            @endif
                        @empty
                            <div class="report-chat-bubble assistant">{{ $assistantGreeting }}, {{ $assistantFirstName }}! 👋 I’m here to help. Ask me anything, or ask about your finances for a thoughtful look at your recorded data.</div>
                        @endforelse
                    </div>
                    <form class="report-chat-form" id="reportChatForm">
                        <label class="visually-hidden" for="reportChatInput">Ask SpendWise AI anything</label>
                        <input id="reportChatInput" type="text" maxlength="1000" required
                               placeholder="Ask me anything…">
                        <button type="submit" aria-label="Send message"><i class="bi bi-send-fill" aria-hidden="true"></i></button>
                    </form>
                    @unless ($assistantConfigured)
                        <p class="report-ai-config-warning" role="status">SpendWise AI needs to be configured by the administrator before it can respond. Your conversation is not sent anywhere until then.</p>
                    @endunless
                    <p class="report-ai-note">Your conversation is kept in your signed-in session. Financial questions use only aggregate totals from your records; transaction descriptions and account identity are not sent. Budget records are not currently available.</p>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('reportChatForm');
    const input = document.getElementById('reportChatInput');
    const log = document.getElementById('reportChatLog');
    const collapseButton = document.getElementById('reportAiCollapse');
    const newChatButton = document.getElementById('reportAiNew');
    const panel = document.getElementById('reportAiPanel');

    function appendInline(parent, text) {
        // Supports **bold**, __bold__, *italic*, _italic_ and `code`; everything else stays plain text.
        const pattern = /(\*\*([^*\n]+?)\*\*|__([^_\n]+?)__|`([^`\n]+?)`|(?<![\w*])\*([^*\s][^*\n]*?)\*(?![\w*])|(?<![\w])_([^_\s][^_\n]*?)_(?![\w]))/g;
        let last = 0;
        let match;
        while ((match = pattern.exec(text)) !== null) {
            if (match.index > last) parent.appendChild(document.createTextNode(text.slice(last, match.index)));
            let node;
            if (match[2] !== undefined || match[3] !== undefined) {
                node = document.createElement('strong');
                node.textContent = match[2] ?? match[3];
            } else if (match[4] !== undefined) {
                node = document.createElement('code');
                node.textContent = match[4];
            } else {
                node = document.createElement('em');
                node.textContent = match[5] ?? match[6];
            }
            parent.appendChild(node);
            last = pattern.lastIndex;
        }
        if (last < text.length) parent.appendChild(document.createTextNode(text.slice(last)));
    }

    // Builds DOM nodes (never innerHTML), so model output cannot inject markup.
    function renderMarkdown(target, text) {
        const fragment = document.createDocumentFragment();
        let paragraph = null;
        let list = null;

        const closeBlocks = function () { paragraph = null; list = null; };

        text.replace(/\r\n?/g, '\n').split('\n').forEach(function (rawLine) {
            const line = rawLine.trimEnd();
            if (line.trim() === '') { closeBlocks(); return; }

            const bullet = line.match(/^\s*[-*•]\s+(.*)$/);
            const numbered = line.match(/^\s*\d+[.)]\s+(.*)$/);
            const heading = line.match(/^\s*#{1,6}\s+(.*)$/);

            if (bullet || numbered) {
                const tag = bullet ? 'UL' : 'OL';
                if (!list || list.tagName !== tag) {
                    list = document.createElement(tag.toLowerCase());
                    fragment.appendChild(list);
                }
                paragraph = null;
                const item = document.createElement('li');
                appendInline(item, (bullet || numbered)[1]);
                list.appendChild(item);
            } else if (heading) {
                closeBlocks();
                const block = document.createElement('p');
                const strong = document.createElement('strong');
                appendInline(strong, heading[1]);
                block.appendChild(strong);
                fragment.appendChild(block);
            } else {
                list = null;
                if (!paragraph) {
                    paragraph = document.createElement('p');
                    fragment.appendChild(paragraph);
                } else {
                    paragraph.appendChild(document.createElement('br'));
                }
                appendInline(paragraph, line);
            }
        });

        target.classList.add('md');
        target.replaceChildren(fragment);
    }

    log.querySelectorAll('.report-chat-bubble.assistant').forEach(function (bubble) {
        renderMarkdown(bubble, bubble.textContent);
        if (bubble.dataset.insight && window.SpendWiseAI && window.SpendWiseAI.renderInsight) {
            try { window.SpendWiseAI.renderInsight(bubble, JSON.parse(bubble.dataset.insight)); } catch (e) { /* skip unreadable saved visuals */ }
        }
    });

    function addMessage(text, kind) {
        const message = document.createElement('div');
        message.className = 'report-chat-bubble ' + kind;
        message.textContent = text;
        log.appendChild(message);
        log.scrollTop = log.scrollHeight;
        return message;
    }

    async function ask(question) {
        const value = question.trim();
        if (!value || form.dataset.loading === 'true') return;

        addMessage(value, 'user');
        const loading = addMessage('Thinking…', 'report-chat-loading');
        form.dataset.loading = 'true';
        form.querySelector('button').disabled = true;
        input.disabled = true;

        let bubble = null;
        let pending = '';
        let shown = '';
        let streamEnded = false;
        let drainResolve = null;
        let lastFrame = 0;
        let rafId = null;

        // Reveal queued text at a steady pace; the speed rises with the backlog so it never lags far behind.
        const pump = function (now) {
            rafId = null;
            const elapsed = Math.min(now - (lastFrame || now), 100);
            lastFrame = now;
            if (pending.length > 0 && bubble) {
                const charsPerSecond = Math.max(40, pending.length * 2.5);
                const count = Math.max(1, Math.round(charsPerSecond * elapsed / 1000));
                shown += pending.slice(0, count);
                pending = pending.slice(count);
                renderMarkdown(bubble, shown);
                log.scrollTop = log.scrollHeight;
            }
            if (pending.length > 0 || !streamEnded) {
                rafId = requestAnimationFrame(pump);
            } else if (drainResolve) {
                drainResolve();
            }
        };
        const startPump = function () {
            if (rafId === null) {
                lastFrame = 0;
                rafId = requestAnimationFrame(pump);
            }
        };

        try {
            const response = await fetch(@json(route('reports.assistant.stream')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/x-ndjson',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    page: 'reports',
                    question: value,
                    start_date: @json($startDate),
                    end_date: @json($endDate)
                })
            });

            if (!response.ok || !response.body) {
                let result = {};
                try { result = await response.json(); } catch {}
                throw new Error(result.message || 'The assistant could not answer right now. Please try again.');
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '';
            let finished = false;
            let finalAnswer = '';
            let finalVisuals = [];
            let finalInsight = null;

            const handle = function (line) {
                if (!line.trim()) return;
                let event;
                try { event = JSON.parse(line); } catch { return; }

                if (event.type === 'token') {
                    if (!bubble) {
                        loading.remove();
                        bubble = addMessage('', 'assistant');
                    }
                    pending += event.text;
                    startPump();
                } else if (event.type === 'done') {
                    finished = true;
                    finalAnswer = event.answer;
                    finalVisuals = event.visuals || [];
                    finalInsight = event.insight || null;
                } else if (event.type === 'error') {
                    throw new Error(event.message);
                }
            };

            while (true) {
                const { done, value: chunk } = await reader.read();
                if (done) break;
                buffer += decoder.decode(chunk, { stream: true });
                const lines = buffer.split('\n');
                buffer = lines.pop();
                lines.forEach(handle);
            }
            handle(buffer);

            if (!finished) {
                throw new Error('The assistant response was interrupted. Please try again.');
            }

            streamEnded = true;
            if (bubble && pending.length > 0) {
                await new Promise(function (resolve) { drainResolve = resolve; startPump(); });
            }
            if (bubble) {
                renderMarkdown(bubble, finalAnswer);
                if (window.SpendWiseAI && finalInsight && window.SpendWiseAI.renderInsight) {
                    window.SpendWiseAI.renderInsight(bubble, finalInsight);
                    log.scrollTop = log.scrollHeight;
                } else if (window.SpendWiseAI && window.SpendWiseAI.renderVisuals) {
                    window.SpendWiseAI.renderVisuals(bubble, finalVisuals);
                    log.scrollTop = log.scrollHeight;
                }
            }
        } catch (error) {
            streamEnded = true;
            pending = '';
            if (rafId !== null) cancelAnimationFrame(rafId);
            loading.remove();
            if (bubble) bubble.remove();
            addMessage(error.message || 'Unable to reach the assistant. Please try again.', 'error');
        } finally {
            form.dataset.loading = 'false';
            form.querySelector('button').disabled = false;
            input.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        const question = input.value;
        input.value = '';
        ask(question);
    });

    document.querySelectorAll('.report-ai-suggestion').forEach(function (button) {
        button.addEventListener('click', function () {
            const list = button.closest('.report-ai-suggestions');
            if (list) {
                list.hidden = true;
                if (list.previousElementSibling) list.previousElementSibling.hidden = true;
            }
            ask(button.textContent);
        });
    });

    newChatButton.addEventListener('click', async function () {
        if (form.dataset.loading === 'true') return;

        newChatButton.disabled = true;
        try {
            const response = await fetch(@json(route('reports.assistant.reset')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            if (!response.ok) {
                throw new Error('Unable to start a new conversation. Please try again.');
            }

            log.replaceChildren();
            document.querySelectorAll('.report-ai-suggestions').forEach(function (list) {
                list.hidden = false;
                if (list.previousElementSibling) list.previousElementSibling.hidden = false;
            });
            addMessage('Hi! What would you like to talk about?', 'assistant');
        } catch (error) {
            addMessage(error.message || 'Unable to start a new conversation. Please try again.', 'error');
        } finally {
            newChatButton.disabled = false;
        }
    });

    collapseButton.addEventListener('click', function () {
        const collapsed = panel.classList.toggle('collapsed');
        collapseButton.setAttribute('aria-expanded', String(!collapsed));
        collapseButton.setAttribute('aria-label', collapsed ? 'Expand assistant' : 'Collapse assistant');
    });
});
</script>
@endpush