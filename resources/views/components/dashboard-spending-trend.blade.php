@props(['months'])

@php
    $months = collect($months)->values();
    $width = 740;
    $height = 214;
    $left = 62;
    $right = 18;
    $top = 20;
    $bottom = 154;
    $plotHeight = $bottom - $top;
    $maximum = (float) $months->max('expenses');
    $maximum = $maximum > 0 ? $maximum : 1;
    $step = $months->count() > 1 ? ($width - $left - $right) / ($months->count() - 1) : 0;
    $valueY = fn (float $value): float => $bottom - ($value / $maximum) * $plotHeight;
    $points = $months->map(fn ($month, $index) => round($left + ($index * $step), 2).','.round($valueY((float) $month['expenses']), 2));
    $linePoints = $points->implode(' ');
    $firstX = $left;
    $lastX = $left + max(0, ($months->count() - 1) * $step);
    $areaPath = 'M'.$firstX.','.$bottom.' L'.$points->implode(' L').' L'.$lastX.','.$bottom.' Z';
    $compactMoney = function (float $amount): string {
        $formatted = $amount >= 1000000
            ? number_format($amount / 1000000, 1).'m'
            : ($amount >= 1000 ? number_format($amount / 1000, 1).'k' : number_format($amount, 0));

        return '₱'.$formatted;
    };
@endphp

@if ($months->sum('expenses') > 0)
    <div class="sw-trend-scroll">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Monthly expenses over the last six months with currency scale">
            <title>Monthly spending trend</title>
            <desc>Recorded expenses for each month, with exact monthly totals available on each data point.</desc>
            @for ($tick = 0; $tick <= 4; $tick++)
                @php
                    $tickValue = $maximum * (1 - $tick / 4);
                    $tickY = $valueY($tickValue);
                @endphp
                <line class="sw-trend-grid" x1="{{ $left }}" y1="{{ $tickY }}" x2="{{ $width - $right }}" y2="{{ $tickY }}"></line>
                <text class="sw-trend-axis" x="{{ $left - 9 }}" y="{{ $tickY + 3 }}" text-anchor="end">{{ $compactMoney($tickValue) }}</text>
            @endfor
            <path class="sw-trend-area" d="{{ $areaPath }}"></path>
            <polyline class="sw-trend-line" points="{{ $linePoints }}"></polyline>
            @foreach ($months as $index => $month)
                @php
                    $x = $left + ($index * $step);
                    $y = $valueY((float) $month['expenses']);
                    $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $month['key']);
                @endphp
                <circle class="sw-trend-point" cx="{{ $x }}" cy="{{ $y }}" r="4"
                        data-tip-title="{{ $month['label'] }}"
                        data-tip-rows="{{ json_encode([['l' => 'Expenses', 'v' => '₱'.number_format((float) $month['expenses'], 2)]]) }}">
                    <title>{{ $month['label'] }} expenses: ₱{{ number_format((float) $month['expenses'], 2) }}</title>
                </circle>
                <text class="sw-trend-month" x="{{ $x }}" y="180" text-anchor="middle">{{ $monthDate->format("M 'y") }}</text>
            @endforeach
        </svg>
    </div>
@else
    <p class="sw-trend-empty">No spending trend is available for the last six months yet.</p>
@endif
