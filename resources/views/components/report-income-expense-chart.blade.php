@props(['months'])

@php
    $months = collect($months)->values();
    $left = 62;
    $step = 76;
    $svgWidth = max(600, $left + $months->count() * $step + 12);
    $plotTop = 18;
    $plotBottom = 174;
    $plotHeight = $plotBottom - $plotTop;
    $maximum = max(0, (float) $months->max('income'), (float) $months->max('expenses'));
    $maximum = $maximum > 0 ? $maximum : 1;
    $valueY = fn (float $value): float => $plotBottom - ($value / $maximum) * $plotHeight;
    $compactMoney = function (float $amount): string {
        $formatted = $amount >= 1000000
            ? number_format($amount / 1000000, 1).'m'
            : ($amount >= 1000 ? number_format($amount / 1000, 1).'k' : number_format($amount, 0));

        return '₱'.$formatted;
    };
@endphp

<div class="report-month-chart" role="group" aria-label="Monthly income and expense comparison">
    <svg viewBox="0 0 {{ $svgWidth }} 222" style="min-width: {{ $svgWidth }}px" role="img" aria-label="Grouped monthly income and expenses with currency scale">
        <title>Monthly income vs. expenses</title>
        <desc>Side-by-side monthly income and expense columns. Hover or touch a column to see its exact amount.</desc>
        @for ($tick = 0; $tick <= 4; $tick++)
            @php
                $tickValue = $maximum * (1 - $tick / 4);
                $tickY = $valueY($tickValue);
            @endphp
            <line class="report-month-grid" x1="{{ $left }}" y1="{{ $tickY }}" x2="{{ $svgWidth - 8 }}" y2="{{ $tickY }}"></line>
            <text class="report-month-axis" x="{{ $left - 8 }}" y="{{ $tickY + 3 }}" text-anchor="end">{{ $compactMoney($tickValue) }}</text>
        @endfor

        @foreach ($months as $index => $month)
            @php
                $center = $left + ($index * $step) + ($step / 2);
                $incomeY = $valueY((float) $month['income']);
                $expenseY = $valueY((float) $month['expenses']);
                $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $month['key']);
                $rows = [
                    ['l' => 'Income', 'v' => '₱'.number_format((float) $month['income'], 2)],
                    ['l' => 'Expenses', 'v' => '₱'.number_format((float) $month['expenses'], 2)],
                ];
            @endphp
            <g data-tip-title="{{ $month['label'] }}" data-tip-rows="{{ json_encode($rows) }}">
                <rect class="report-month-bar income" x="{{ $center - 17 }}" y="{{ $incomeY }}" width="15" height="{{ max(0, $plotBottom - $incomeY) }}" rx="4">
                    <title>{{ $month['label'] }} Income: ₱{{ number_format((float) $month['income'], 2) }}</title>
                </rect>
                <rect class="report-month-bar expenses" x="{{ $center + 2 }}" y="{{ $expenseY }}" width="15" height="{{ max(0, $plotBottom - $expenseY) }}" rx="4">
                    <title>{{ $month['label'] }} Expenses: ₱{{ number_format((float) $month['expenses'], 2) }}</title>
                </rect>
                <text class="report-month-label" x="{{ $center }}" y="197" text-anchor="middle">{{ $monthDate->format('M') }}</text>
                <text class="report-month-year" x="{{ $center }}" y="211" text-anchor="middle">{{ $monthDate->format('Y') }}</text>
            </g>
        @endforeach
    </svg>
</div>
<div class="report-month-legend" aria-label="Chart legend">
    <span><i class="income-color"></i> Income</span>
    <span><i class="expense-color"></i> Expenses</span>
</div>
