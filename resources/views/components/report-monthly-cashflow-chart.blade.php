@props(['months'])

@php
    $chartMonths = collect($months)->map(fn (array $month): array => [
        'key' => $month['key'],
        'label' => $month['label'],
        'income' => round((float) $month['income'], 2),
        'expenses' => round((float) $month['expenses'], 2),
        'net' => round((float) $month['income'] - (float) $month['expenses'], 2),
    ])->values();
    $monthCount = $chartMonths->count();
    $defaultRange = $monthCount >= 6 ? '6M' : ($monthCount >= 3 ? '3M' : 'ALL');
    $rangeCounts = ['1M' => 1, '3M' => 3, '6M' => 6, '1Y' => 12];
    $visibleMonths = $defaultRange === 'ALL'
        ? $chartMonths
        : $chartMonths->slice(-$rangeCounts[$defaultRange]);
    $chartTotals = [
        'income' => round((float) $visibleMonths->sum('income'), 2),
        'expenses' => round((float) $visibleMonths->sum('expenses'), 2),
    ];
    $chartTotals['net'] = round($chartTotals['income'] - $chartTotals['expenses'], 2);
    $formatAmount = fn (float $amount): string => ($amount < 0 ? '-₱' : '₱').number_format(abs($amount), 2);
@endphp

<section class="report-cf-widget" data-cf-chart data-months="{{ json_encode($chartMonths->all(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
         aria-label="Monthly cash flow chart">
    <div class="report-cf-summary" aria-label="Totals for the displayed chart range">
        <div class="report-cf-total income">
            <span>Income total</span>
            <strong data-cf-total="income">{{ $formatAmount($chartTotals['income']) }}</strong>
        </div>
        <div class="report-cf-total expenses">
            <span>Expenses total</span>
            <strong data-cf-total="expenses">{{ $formatAmount($chartTotals['expenses']) }}</strong>
        </div>
        <div class="report-cf-total net {{ $chartTotals['net'] < 0 ? 'negative' : 'positive' }}">
            <span>Net cash flow</span>
            <strong data-cf-total="net">{{ $chartTotals['net'] > 0 ? '+' : '' }}{{ $formatAmount($chartTotals['net']) }}</strong>
        </div>
    </div>

    <div class="report-cf-toolbar">
        <p>Monthly totals within the selected report dates</p>
        <div class="report-cf-ranges" role="group" aria-label="Cash flow chart time range">
            @foreach (['1M' => 1, '3M' => 3, '6M' => 6, '1Y' => 12, 'ALL' => null] as $range => $count)
                <button type="button" data-cf-range="{{ $range }}"
                        aria-pressed="{{ $defaultRange === $range ? 'true' : 'false' }}"
                        @if ($count && $monthCount < $count) disabled @endif>{{ $range }}</button>
            @endforeach
        </div>
    </div>

    <div class="report-cf-viewport" data-cf-viewport>
        <div data-cf-canvas role="status">Preparing the interactive cash-flow chart…</div>
    </div>

    <div class="report-cf-legend" aria-label="Chart legend">
        <span><i class="income"></i>Income</span>
        <span><i class="expenses"></i>Expenses</span>
        <span><i class="net"></i>Net cash flow</span>
    </div>

    <noscript>
        <p class="report-cf-noscript">Enable JavaScript to use the interactive chart. Monthly values are listed below.</p>
        <div class="report-table-wrap">
            <table class="report-table">
                <thead><tr><th>Month</th><th>Income</th><th>Expenses</th><th>Net cash flow</th></tr></thead>
                <tbody>
                    @foreach ($chartMonths as $month)
                        <tr>
                            <td>{{ $month['label'] }}</td>
                            <td>₱{{ number_format($month['income'], 2) }}</td>
                            <td>₱{{ number_format($month['expenses'], 2) }}</td>
                            <td>{{ $formatAmount($month['net']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </noscript>
</section>

<script>
(function () {
    function initializeCashFlowCharts() {
        document.querySelectorAll('[data-cf-chart]').forEach(function (chart) {
            if (chart.dataset.initialized === 'true') return;
            chart.dataset.initialized = 'true';

            const sourceMonths = JSON.parse(chart.dataset.months);
            const canvas = chart.querySelector('[data-cf-canvas]');
            const rangeButtons = Array.from(chart.querySelectorAll('[data-cf-range]'));
            const totals = {
                income: chart.querySelector('[data-cf-total="income"]'),
                expenses: chart.querySelector('[data-cf-total="expenses"]'),
                net: chart.querySelector('[data-cf-total="net"]')
            };
            const svgNamespace = 'http://www.w3.org/2000/svg';
            const money = new Intl.NumberFormat('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const compactMoney = function (amount) {
                const sign = amount < 0 ? '-₱' : '₱';
                const absolute = Math.abs(amount);
                if (absolute >= 1000000) return sign + (absolute / 1000000).toFixed(1) + 'm';
                if (absolute >= 1000) return sign + (absolute / 1000).toFixed(1) + 'k';
                return sign + new Intl.NumberFormat('en-PH', { maximumFractionDigits: 0 }).format(absolute);
            };
            const exactMoney = function (amount) {
                return (amount < 0 ? '-₱' : '₱') + money.format(Math.abs(amount));
            };
            const createSvg = function (name, attributes, text) {
                const element = document.createElementNS(svgNamespace, name);
                Object.keys(attributes || {}).forEach(function (key) {
                    element.setAttribute(key, attributes[key]);
                });
                if (text !== undefined) element.textContent = text;
                return element;
            };
            const niceStep = function (rawStep) {
                const magnitude = Math.pow(10, Math.floor(Math.log10(rawStep)));
                const fraction = rawStep / magnitude;
                const niceFraction = fraction <= 1 ? 1 : (fraction <= 2 ? 2 : (fraction <= 5 ? 5 : 10));
                return niceFraction * magnitude;
            };
            const smoothPath = function (points) {
                if (!points.length) return '';
                let path = 'M ' + points[0].x + ' ' + points[0].y;
                for (let index = 0; index < points.length - 1; index++) {
                    const previous = points[Math.max(0, index - 1)];
                    const current = points[index];
                    const next = points[index + 1];
                    const following = points[Math.min(points.length - 1, index + 2)];
                    const controlOneX = current.x + (next.x - previous.x) / 6;
                    const controlOneY = current.y + (next.y - previous.y) / 6;
                    const controlTwoX = next.x - (following.x - current.x) / 6;
                    const controlTwoY = next.y - (following.y - current.y) / 6;
                    path += ' C ' + controlOneX + ' ' + controlOneY + ', ' + controlTwoX + ' ' + controlTwoY + ', ' + next.x + ' ' + next.y;
                }
                return path;
            };
            const splitBySign = function (points) {
                if (!points.length) return [];
                const segments = [];
                let current = [points[0]];
                let positive = points[0].value >= 0;
                for (let index = 1; index < points.length; index++) {
                    const previous = points[index - 1];
                    const next = points[index];
                    if ((previous.value < 0 && next.value > 0) || (previous.value > 0 && next.value < 0)) {
                        const ratio = Math.abs(previous.value) / (Math.abs(previous.value) + Math.abs(next.value));
                        const crossing = { x: previous.x + (next.x - previous.x) * ratio, y: previous.zeroY, value: 0, zeroY: previous.zeroY };
                        current.push(crossing);
                        segments.push({ points: current, positive: positive });
                        current = [crossing, next];
                        positive = next.value >= 0;
                    } else {
                        current.push(next);
                    }
                }
                segments.push({ points: current, positive: positive });
                return segments;
            };
            const activateCrosshair = function (svg, index, pointerY) {
                const points = svg.__cashFlowPoints;
                if (!points || !points[index]) return;
                const crosshair = svg.__cashFlowCrosshair;
                const point = points[index];
                crosshair.vertical.setAttribute('x1', point.x);
                crosshair.vertical.setAttribute('x2', point.x);
                crosshair.horizontal.setAttribute('y1', pointerY);
                crosshair.horizontal.setAttribute('y2', pointerY);
                crosshair.group.setAttribute('visibility', 'visible');
                svg.querySelectorAll('[data-cf-point]').forEach(function (marker) {
                    marker.classList.toggle('active', Number(marker.dataset.cfPoint) === index);
                });
            };
            const render = function (visibleMonths, range) {
                const months = visibleMonths.map(function (month) {
                    const income = Number(month.income) || 0;
                    const expenses = Number(month.expenses) || 0;
                    return { key: month.key, label: month.label, income: income, expenses: expenses, net: Math.round((income - expenses) * 100) / 100 };
                });
                if (!months.some(function (month) { return month.income > 0 || month.expenses > 0; })) {
                    canvas.classList.add('report-cf-empty');
                    canvas.textContent = 'No income or expense transactions are recorded in this report range.';
                    totals.income.textContent = exactMoney(0);
                    totals.expenses.textContent = exactMoney(0);
                    totals.net.textContent = exactMoney(0);
                    totals.net.parentElement.classList.remove('negative');
                    totals.net.parentElement.classList.add('positive');
                    canvas.setAttribute('role', 'status');
                    return;
                }
                canvas.classList.remove('report-cf-empty');
                const viewportWidth = chart.querySelector('[data-cf-viewport]').clientWidth || 640;
                const width = months.length === 1
                    ? Math.max(240, viewportWidth)
                    : Math.max(640, 154 + Math.max(0, months.length - 1) * 88);
                const height = 438;
                const left = 38;
                const right = 76;
                const top = 24;
                const bottom = 248;
                const flowTop = 294;
                const flowBottom = 370;
                const plotWidth = width - left - right;
                const plotHeight = bottom - top;
                const firstX = months.length > 1 ? left + 18 : left + plotWidth / 2;
                const finalX = months.length > 1 ? width - right - 18 : firstX;
                const pointStep = months.length > 1 ? (finalX - firstX) / (months.length - 1) : 0;
                const flowMaximum = Math.max(1, ...months.flatMap(function (month) { return [month.income, month.expenses]; }));
                const minValue = Math.min(0, ...months.map(function (month) { return month.net; }));
                const maxValue = Math.max(0, ...months.flatMap(function (month) { return [month.income, month.expenses, month.net]; }));
                const rawStep = Math.max((maxValue - minValue) / 4, 1);
                const tickStep = niceStep(rawStep);
                const domainMin = Math.floor(minValue / tickStep) * tickStep;
                const domainMax = Math.max(tickStep, Math.ceil(maxValue / tickStep) * tickStep);
                const y = function (value) {
                    return top + ((domainMax - value) / (domainMax - domainMin)) * plotHeight;
                };
                const baseline = y(0);
                const points = months.map(function (month, index) {
                    return {
                        x: months.length > 1 ? firstX + index * pointStep : firstX,
                        income: month.income,
                        expenses: month.expenses,
                        net: month.net,
                        incomeY: y(month.income),
                        expensesY: y(month.expenses),
                        netY: y(month.net),
                        zeroY: baseline
                    };
                });
                const svg = createSvg('svg', {
                    class: 'report-cf-svg',
                    viewBox: '0 0 ' + width + ' ' + height,
                    style: 'min-width:' + width + 'px',
                    role: 'img',
                    'aria-label': 'Monthly income, expenses, and net cash flow time-series chart'
                });
                svg.appendChild(createSvg('title', {}, 'Monthly cash-flow trend'));
                svg.appendChild(createSvg('desc', {}, 'Smooth lines compare actual monthly income, expenses, and net cash flow. A lower relative-flow panel compares monthly income and expense totals. Hover or focus a month for exact values.'));
                svg.appendChild(createSvg('rect', {
                    class: 'report-cf-volume-bg',
                    x: left, y: flowTop, width: plotWidth, height: flowBottom - flowTop, rx: 5
                }));

                const grid = createSvg('g', { 'aria-hidden': 'true' });
                for (let value = domainMin; value <= domainMax + tickStep / 100; value += tickStep) {
                    const tickY = y(value);
                    grid.appendChild(createSvg('line', {
                        class: value === 0 ? 'report-cf-zero' : 'report-cf-grid',
                        x1: left, y1: tickY, x2: width - right, y2: tickY
                    }));
                    grid.appendChild(createSvg('text', {
                        class: 'report-cf-axis',
                        x: width - right + 9, y: tickY + 4, 'text-anchor': 'start'
                    }, compactMoney(value)));
                }
                points.forEach(function (point) {
                    grid.appendChild(createSvg('line', {
                        class: 'report-cf-xgrid',
                        x1: point.x, y1: top, x2: point.x, y2: flowBottom
                    }));
                });
                grid.appendChild(createSvg('text', {
                    class: 'report-cf-axis-title',
                    x: width - right + 9, y: top - 8, 'text-anchor': 'start'
                }, 'PHP'));
                grid.appendChild(createSvg('text', {
                    class: 'report-cf-volume-title',
                    x: left, y: flowTop - 9, 'text-anchor': 'start'
                }, 'MONTHLY FLOW · RELATIVE TO PERIOD PEAK'));
                [1, 0.5, 0].forEach(function (ratio) {
                    const flowY = flowBottom - ratio * 58;
                    grid.appendChild(createSvg('line', {
                        class: 'report-cf-volume-grid',
                        x1: left, y1: flowY, x2: width - right, y2: flowY
                    }));
                    grid.appendChild(createSvg('text', {
                        class: 'report-cf-volume-axis',
                        x: left - 7, y: flowY + 3, 'text-anchor': 'end'
                    }, Math.round(ratio * 100) + '%'));
                });
                svg.appendChild(grid);

                const netPoints = points.map(function (point) {
                    return { x: point.x, y: point.netY, value: point.net, zeroY: baseline };
                });
                splitBySign(netPoints).forEach(function (segment) {
                    const signClass = segment.positive ? 'positive' : 'negative';
                    const first = segment.points[0];
                    const last = segment.points[segment.points.length - 1];
                    const area = smoothPath(segment.points) + ' L ' + last.x + ' ' + baseline + ' L ' + first.x + ' ' + baseline + ' Z';
                    svg.appendChild(createSvg('path', { class: 'report-cf-area ' + signClass, d: area }));
                    if (segment.points.length > 1) {
                        svg.appendChild(createSvg('path', { class: 'report-cf-line report-cf-line-net ' + signClass, d: smoothPath(segment.points) }));
                    }
                });

                if (points.length > 1) {
                    svg.appendChild(createSvg('path', {
                        class: 'report-cf-line report-cf-line-income',
                        d: smoothPath(points.map(function (point) { return { x: point.x, y: point.incomeY }; }))
                    }));
                    svg.appendChild(createSvg('path', {
                        class: 'report-cf-line report-cf-line-expenses',
                        d: smoothPath(points.map(function (point) { return { x: point.x, y: point.expensesY }; }))
                    }));
                }

                const flowBars = createSvg('g', { class: 'report-cf-volume-bars', 'aria-hidden': 'true' });
                points.forEach(function (point) {
                    const bucketWidth = months.length > 1 ? pointStep : plotWidth;
                    const barWidth = Math.min(12, Math.max(4, bucketWidth * 0.16));
                    const gap = Math.max(2, barWidth * 0.28);
                    [
                        { type: 'income', value: point.income, x: point.x - gap / 2 - barWidth },
                        { type: 'expenses', value: point.expenses, x: point.x + gap / 2 }
                    ].forEach(function (bar) {
                        const barHeight = (bar.value / flowMaximum) * 58;
                        if (barHeight <= 0) return;
                        flowBars.appendChild(createSvg('rect', {
                            class: 'report-cf-volume-bar ' + bar.type,
                            x: bar.x,
                            y: flowBottom - barHeight,
                            width: barWidth,
                            height: barHeight,
                            rx: 1.5
                        }));
                    });
                });
                svg.appendChild(flowBars);

                points.forEach(function (point, index) {
                    const month = months[index];
                    const colors = [
                        { name: 'income', value: point.income, cy: point.incomeY },
                        { name: 'expenses', value: point.expenses, cy: point.expensesY },
                        { name: 'net', value: point.net, cy: point.netY }
                    ];
                    colors.forEach(function (series) {
                        const markerSize = series.name === 'net' ? 9 : 7;
                        const marker = createSvg('rect', {
                            class: 'report-cf-point ' + series.name + (series.name === 'net' && series.value < 0 ? ' negative' : ''),
                            x: point.x - markerSize / 2,
                            y: series.cy - markerSize / 2,
                            width: markerSize,
                            height: markerSize,
                            rx: 1,
                            'data-cf-point': index,
                            'aria-hidden': 'true'
                        });
                        svg.appendChild(marker);
                    });

                    const date = new Date(month.key + '-01T00:00:00');
                    svg.appendChild(createSvg('text', {
                        class: 'report-cf-month',
                        x: point.x,
                        y: flowBottom + 24,
                        'text-anchor': 'middle'
                    }, date.toLocaleString('en', { month: 'short' })));
                    const previousYear = index > 0 ? months[index - 1].key.slice(0, 4) : null;
                    if (index === 0 || previousYear !== month.key.slice(0, 4)) {
                        svg.appendChild(createSvg('text', {
                            class: 'report-cf-year',
                            x: point.x,
                            y: flowBottom + 40,
                            'text-anchor': 'middle'
                        }, month.key.slice(0, 4)));
                    }
                });

                const crosshairGroup = createSvg('g', { class: 'report-cf-crosshair', visibility: 'hidden', 'aria-hidden': 'true' });
                const vertical = createSvg('line', { class: 'report-cf-crosshair-v', x1: 0, y1: top, x2: 0, y2: flowBottom });
                const horizontal = createSvg('line', { class: 'report-cf-crosshair-h', x1: left, y1: top, x2: width - right, y2: top });
                crosshairGroup.appendChild(vertical);
                crosshairGroup.appendChild(horizontal);
                svg.appendChild(crosshairGroup);
                svg.__cashFlowPoints = points;
                svg.__cashFlowCrosshair = { group: crosshairGroup, vertical: vertical, horizontal: horizontal };

                const hitLayer = createSvg('g', { class: 'report-cf-hit-layer' });
                points.forEach(function (point, index) {
                    const month = months[index];
                    const previousX = index === 0 ? left : (points[index - 1].x + point.x) / 2;
                    const nextX = index === points.length - 1 ? width - right : (point.x + points[index + 1].x) / 2;
                    const rows = [
                        { l: 'Income', v: exactMoney(point.income) },
                        { l: 'Expenses', v: exactMoney(point.expenses) },
                        { l: 'Net cash flow', v: (point.net > 0 ? '+' : '') + exactMoney(point.net) }
                    ];
                    const hit = createSvg('rect', {
                        class: 'report-cf-hit',
                        x: previousX,
                        y: top,
                        width: Math.max(1, nextX - previousX),
                        height: flowBottom - top,
                        'data-month-index': index,
                        'data-tip-title': month.label,
                        'data-tip-color': point.net < 0 ? '#c85e6b' : '#2f704f',
                        'data-tip-rows': JSON.stringify(rows),
                        tabindex: index === 0 ? '0' : '-1',
                        'aria-label': month.label + '. Income ' + exactMoney(point.income) + '. Expenses ' + exactMoney(point.expenses) + '. Net cash flow ' + (point.net > 0 ? '+' : '') + exactMoney(point.net)
                    });
                    hitLayer.appendChild(hit);
                });
                svg.appendChild(hitLayer);

                svg.addEventListener('pointermove', function (event) {
                    const matrix = svg.getScreenCTM();
                    if (!matrix) return;
                    const cursor = svg.createSVGPoint();
                    cursor.x = event.clientX;
                    cursor.y = event.clientY;
                    const local = cursor.matrixTransform(matrix.inverse());
                    const index = points.reduce(function (closest, point, candidate) {
                        return Math.abs(point.x - local.x) < Math.abs(points[closest].x - local.x) ? candidate : closest;
                    }, 0);
                    activateCrosshair(svg, index, Math.max(top, Math.min(bottom, local.y)));
                });
                svg.addEventListener('pointerleave', function () {
                    crosshairGroup.setAttribute('visibility', 'hidden');
                    svg.querySelectorAll('.report-cf-point.active').forEach(function (marker) { marker.classList.remove('active'); });
                });
                svg.addEventListener('focusin', function (event) {
                    const hit = event.target.closest('[data-month-index]');
                    if (hit) activateCrosshair(svg, Number(hit.dataset.monthIndex), baseline);
                });
                svg.addEventListener('keydown', function (event) {
                    const hit = event.target.closest('[data-month-index]');
                    if (!hit || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                    event.preventDefault();
                    const current = Number(hit.dataset.monthIndex);
                    const next = event.key === 'Home' ? 0 : (event.key === 'End' ? points.length - 1 : Math.max(0, Math.min(points.length - 1, current + (event.key === 'ArrowRight' ? 1 : -1))));
                    const nextHit = svg.querySelector('[data-month-index="' + next + '"]');
                    if (nextHit) {
                        hit.setAttribute('tabindex', '-1');
                        nextHit.setAttribute('tabindex', '0');
                        nextHit.focus();
                    }
                });
                canvas.replaceChildren(svg);
                const viewport = chart.querySelector('[data-cf-viewport]');
                viewport.scrollLeft = viewport.scrollWidth;
                canvas.setAttribute('role', 'group');
                canvas.setAttribute('aria-label', 'Interactive monthly financial chart, range ' + range);

                const sum = function (field) {
                    return months.reduce(function (total, month) { return total + month[field]; }, 0);
                };
                const incomeTotal = Math.round(sum('income') * 100) / 100;
                const expenseTotal = Math.round(sum('expenses') * 100) / 100;
                const netTotal = Math.round((incomeTotal - expenseTotal) * 100) / 100;
                totals.income.textContent = exactMoney(incomeTotal);
                totals.expenses.textContent = exactMoney(expenseTotal);
                totals.net.textContent = (netTotal > 0 ? '+' : '') + exactMoney(netTotal);
                totals.net.parentElement.classList.toggle('negative', netTotal < 0);
                totals.net.parentElement.classList.toggle('positive', netTotal >= 0);
            };
            const updateRange = function (range) {
                const size = { '1M': 1, '3M': 3, '6M': 6, '1Y': 12 }[range];
                const visibleMonths = size ? sourceMonths.slice(-size) : sourceMonths;
                rangeButtons.forEach(function (button) {
                    button.setAttribute('aria-pressed', button.dataset.cfRange === range ? 'true' : 'false');
                });
                render(visibleMonths, range);
            };

            chart.querySelector('.report-cf-ranges').addEventListener('click', function (event) {
                const button = event.target.closest('[data-cf-range]');
                if (button && !button.disabled) updateRange(button.dataset.cfRange);
            });
            const initialButton = rangeButtons.find(function (button) { return button.getAttribute('aria-pressed') === 'true'; });
            updateRange(initialButton ? initialButton.dataset.cfRange : 'ALL');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeCashFlowCharts, { once: true });
    } else {
        initializeCashFlowCharts();
    }
})();
</script>
