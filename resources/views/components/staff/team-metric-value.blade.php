{{--
    <x-staff.team-metric-value :metrics="$this->metrics" metric="stale" :value="3" />

    A team's number for one metric, green when it is better than the average
    team and red when it is worse (for metrics where direction matters).
    Add `suffix="%"` for percentages and `:show-average="true"` to print the
    average underneath.
--}}
@props(['metrics', 'metric', 'value', 'suffix' => '', 'showAverage' => false])

@php
    $standing = $metrics->canCompare() ? $metrics->standing($metric, $value) : 'neutral';
    $average = $metrics->average($metric);
@endphp

<span {{ $attributes->class('inline-flex flex-col') }}>
    <span @class([
        'tabular-nums',
        'text-green-700 dark:text-green-400' => $standing === 'better',
        'text-red-700 dark:text-red-400' => $standing === 'worse',
    ])>
        {{ App\Support\TeamCaseMetrics::format($value) }}{{ $value === null ? '' : $suffix }}
        @if ($standing !== 'neutral')
            <span class="sr-only">{{ $standing === 'better' ? __('(better than average)') : __('(worse than average)') }}</span>
        @endif
    </span>
    @if ($showAverage && $metrics->canCompare())
        <span class="text-xs text-zinc-500">{{ __('avg :value', ['value' => App\Support\TeamCaseMetrics::format($average).($average === null ? '' : $suffix)]) }}</span>
    @endif
</span>
