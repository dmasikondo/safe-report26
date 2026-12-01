{{--
    <x-metrics.stat :label="__('New reports')" metric="received" :comparison="$metrics->compare('received')" />
    <x-metrics.stat :label="__('Open now')" :value="12" :href="…" />

    A headline number. With a comparison (CaseMetrics::compare()) it also
    shows the change against the previous period, green when that change is
    good for this metric and red when it is bad, with an arrow and words so
    colour is never the only signal.
--}}
@props([
    'label',
    'value' => null,
    'metric' => null,
    'comparison' => null,
    'unit' => '',
    'href' => null,
    'hint' => null,
])

@use('App\Support\Metrics\MetricDirection')

@php
    $current = $comparison['current'] ?? $value;
    $change = $comparison['change'] ?? null;
    $standing = $comparison && $metric ? MetricDirection::compare($metric, $comparison['current'], $comparison['previous']) : MetricDirection::NEUTRAL;
    $display = $current === null ? '—' : MetricDirection::format($current).$unit;
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->class([
        'flex flex-col gap-1 rounded-xl border border-zinc-200 bg-white px-4 py-3 print:break-inside-avoid dark:border-zinc-700 dark:bg-zinc-900',
        'transition hover:border-zinc-300 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 dark:hover:border-zinc-500' => $href,
    ]) }}
>
    <span class="text-sm text-zinc-600 dark:text-zinc-400" @if ($hint) title="{{ $hint }}" @endif>{{ $label }}</span>
    <span class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">{{ $display }}</span>

    @if ($comparison !== null)
        <span @class([
            'flex items-center gap-1 text-xs',
            'text-green-700 dark:text-green-400' => $standing === MetricDirection::BETTER,
            'text-red-700 dark:text-red-400' => $standing === MetricDirection::WORSE,
            'text-zinc-500' => $standing === MetricDirection::NEUTRAL,
        ])>
            @if ($change === null)
                {{ __('No earlier figure to compare') }}
            @elseif ((float) $change === 0.0)
                {{ __('Same as previous period') }}
            @else
                <flux:icon :name="$change > 0 ? 'arrow-trending-up' : 'arrow-trending-down'" variant="micro" />
                {{ __(':change vs previous period', ['change' => ($change > 0 ? '+' : '−').MetricDirection::format(abs($change)).$unit]) }}
                @if ($standing !== MetricDirection::NEUTRAL)
                    <span class="sr-only">({{ $standing === MetricDirection::BETTER ? __('an improvement') : __('a decline') }})</span>
                @endif
            @endif
        </span>
    @endif
</{{ $tag }}>
