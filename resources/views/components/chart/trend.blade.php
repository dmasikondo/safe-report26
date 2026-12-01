{{--
    <x-chart.trend
        :title="__('New reports and resolved')"
        :labels="['2026-11-01' => '1 Nov', …]"
        :series="[['name' => __('New reports'), 'values' => [1, 0, …]], ['name' => __('Resolved or closed'), 'values' => […]]]"
    />

    Change over time: one 2px line per series across the period's buckets,
    a light wash under the first, end markers with the latest value, and a
    hover tooltip for every bucket. A legend always names the series.
--}}
@props([
    'title',
    'description' => null,
    'labels' => [],
    'series' => [],
    'emptyMessage' => null,
])

@php
    // Wide and shallow, so text stays close to its normal size when the chart fills a card.
    $width = 960;
    $height = 260;
    $left = 40;
    $right = 44;
    $top = 14;
    $bottom = 30;
    $plotWidth = $width - $left - $right;
    $plotHeight = $height - $top - $bottom;

    $keys = array_keys($labels);
    $count = count($keys);
    $highest = max(0, ...array_merge([0], ...array_map(fn (array $line): array => $line['values'], $series)));
    $isEmpty = $count === 0 || $highest === 0;

    // A clean top for the axis: 1, 2 or 5 × a power of ten, and at least 4 so small counts read as whole numbers.
    $magnitude = 10 ** max(0, floor(log10(max(1, $highest))));
    $axisMax = max(4, collect([1, 2, 5, 10])->map(fn ($step) => $step * $magnitude)->first(fn ($candidate) => $candidate >= $highest));
    $ticks = [0, $axisMax / 2, $axisMax];

    $x = fn (int $index): float => round($left + ($count === 1 ? $plotWidth / 2 : $index * $plotWidth / ($count - 1)), 2);
    $y = fn (int|float $value): float => round($top + $plotHeight - ($value / $axisMax * $plotHeight), 2);

    // Counted back from the last bucket, so the final label is always shown and never crowds its neighbour.
    $labelEvery = max(1, (int) ceil($count / 8));
    $showLabel = fn (int $index): bool => ($count - 1 - $index) % $labelEvery === 0;
    $columnWidth = $count > 1 ? $plotWidth / ($count - 1) : $plotWidth;

    // End labels only when the lines finish far enough apart to tell which is which.
    $endValues = array_map(fn (array $line) => end($line['values']), $series);
    $endLabelsFit = count($series) < 2 || abs($y($endValues[0]) - $y($endValues[1])) >= 14;
@endphp

<x-chart.frame
    :title="$title"
    :description="$description"
    :empty="$isEmpty"
    :empty-message="$emptyMessage"
    :table="[
        'columns' => ['', ...array_column($series, 'name')],
        'rows' => array_map(fn (int $index): array => [$labels[$keys[$index]], ...array_map(fn (array $line): string => (string) $line['values'][$index], $series)], $count > 0 ? range(0, $count - 1) : []),
    ]"
    {{ $attributes }}
>
    <svg viewBox="0 0 {{ $width }} {{ $height }}" class="h-auto w-full" role="img" aria-label="{{ $title }}">
        {{-- Gridlines and y-axis ticks --}}
        @foreach ($ticks as $tick)
            <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" stroke="var(--viz-grid)" stroke-width="1" />
            <text x="{{ $left - 8 }}" y="{{ $y($tick) }}" text-anchor="end" dominant-baseline="central" class="fill-[var(--viz-text-muted)] text-[11px] tabular-nums">{{ App\Support\Metrics\MetricDirection::format($tick) }}</text>
        @endforeach

        {{-- X-axis labels, thinned so they never collide --}}
        @foreach ($keys as $index => $key)
            @if ($showLabel($index))
                <text x="{{ $x($index) }}" y="{{ $height - 10 }}" text-anchor="middle" class="fill-[var(--viz-text-muted)] text-[11px]">{{ $labels[$key] }}</text>
            @endif
        @endforeach

        {{-- A wash under the first series, then every line --}}
        @foreach ($series as $seriesIndex => $line)
            @php
                $points = collect($line['values'])->map(fn ($value, $index) => $x($index).','.$y($value))->join(' ');
            @endphp
            @if ($seriesIndex === 0 && $count > 1)
                <polygon points="{{ $x(0) }},{{ $y(0) }} {{ $points }} {{ $x($count - 1) }},{{ $y(0) }}" fill="var(--viz-series-1)" fill-opacity="0.1" />
            @endif
            <polyline points="{{ $points }}" fill="none" stroke="var(--viz-series-{{ $seriesIndex + 1 }})" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
        @endforeach

        {{-- End markers (with a surface ring) and their latest values --}}
        @foreach ($series as $seriesIndex => $line)
            @php $last = end($line['values']); @endphp
            <circle cx="{{ $x($count - 1) }}" cy="{{ $y($last) }}" r="4" fill="var(--viz-series-{{ $seriesIndex + 1 }})" stroke="var(--viz-surface)" stroke-width="2" />
            @if ($endLabelsFit)
                <text x="{{ $x($count - 1) + 9 }}" y="{{ $y($last) }}" dominant-baseline="central" class="fill-[var(--viz-text)] text-[11px] font-medium tabular-nums">{{ $last }}</text>
            @endif
        @endforeach

        {{-- Hover targets: one full-height column per bucket, wider than the marks --}}
        @foreach ($keys as $index => $key)
            <rect
                x="{{ max($left - 4, $x($index) - $columnWidth / 2) }}" y="{{ $top }}"
                width="{{ $columnWidth }}" height="{{ $plotHeight }}"
                class="fill-transparent hover:fill-zinc-400/10"
            ><title>{{ $labels[$key] }} — {{ collect($series)->map(fn ($line) => $line['name'].': '.$line['values'][$index])->join(', ') }}</title></rect>
        @endforeach
    </svg>

    @if (count($series) > 1)
        <x-slot:legend>
            @foreach ($series as $seriesIndex => $line)
                <x-chart.legend-item :slot-number="$seriesIndex + 1" :label="$line['name']" shape="line" />
            @endforeach
        </x-slot:legend>
    @endif
</x-chart.frame>
