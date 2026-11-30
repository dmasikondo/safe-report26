{{--
    <x-chart.donut
        :title="__('Cases by status')"
        :segments="[['label' => 'Received', 'value' => 3, 'href' => '…'], …]"
        :total-label="__('cases')"
    />

    Parts of one whole: a ring with the total in the middle and a legend that
    lists each part's count and share (links when an href is given). Give
    each segment a fixed 'slot' (1-6) so its colour follows the entity, not
    its position; without one, segments take slots in the order given.
--}}
@props([
    'title',
    'description' => null,
    'segments' => [],
    'totalLabel' => null,
    'emptyMessage' => null,
])

@php
    $segments = array_values(array_filter(
        array_map(fn (array $segment, int $index): array => [...$segment, 'slot' => $segment['slot'] ?? $index + 1], $segments, array_keys(array_values($segments))),
        fn (array $segment): bool => $segment['value'] > 0,
    ));
    $total = array_sum(array_column($segments, 'value'));
    $radius = 40;
    $circumference = 2 * M_PI * $radius;
    // A 2px surface gap between parts, in the ring's units (the ring is drawn 120 units wide).
    $gap = count($segments) > 1 ? 2 : 0;
    $offset = 0;
    $share = fn (int|float $value): string => $total > 0 ? round($value / $total * 100).'%' : '0%';
@endphp

<x-chart.frame
    :title="$title"
    :description="$description"
    :empty="$total === 0"
    :empty-message="$emptyMessage"
    :table="[
        'columns' => ['', __('Count'), __('Share')],
        'rows' => array_map(fn (array $segment): array => [$segment['label'], (string) $segment['value'], $share($segment['value'])], $segments),
    ]"
    {{ $attributes }}
>
    <div class="flex flex-wrap items-center gap-6">
        <svg viewBox="0 0 120 120" class="size-32 shrink-0 -rotate-90" role="img" aria-label="{{ $title }}: {{ collect($segments)->map(fn ($segment) => $segment['label'].' '.$segment['value'])->join(', ') }}">
            <circle cx="60" cy="60" r="{{ $radius }}" fill="none" stroke="var(--viz-track)" stroke-width="14" />
            @foreach ($segments as $index => $segment)
                @php
                    $length = $segment['value'] / $total * $circumference;
                    $visible = max(0.5, $length - $gap);
                @endphp
                <circle
                    cx="60" cy="60" r="{{ $radius }}" fill="none"
                    stroke="var(--viz-series-{{ $segment['slot'] }})" stroke-width="14"
                    stroke-dasharray="{{ round($visible, 3) }} {{ round($circumference - $visible, 3) }}"
                    stroke-dashoffset="{{ round(-$offset, 3) }}"
                ><title>{{ $segment['label'] }}: {{ $segment['value'] }} ({{ $share($segment['value']) }})</title></circle>
                @php $offset += $length; @endphp
            @endforeach
            <text x="60" y="60" transform="rotate(90 60 60)" text-anchor="middle" dominant-baseline="central" class="fill-[var(--viz-text)] text-[22px] font-semibold">{{ $total }}</text>
            @if ($totalLabel)
                <text x="60" y="78" transform="rotate(90 60 60)" text-anchor="middle" class="fill-[var(--viz-text-muted)] text-[9px]">{{ $totalLabel }}</text>
            @endif
        </svg>

        <ul class="flex min-w-40 flex-1 flex-col gap-1.5 text-sm">
            @foreach ($segments as $index => $segment)
                <li wire:key="segment-{{ md5($title.$segment['label']) }}">
                    @if (isset($segment['href']))
                        <a href="{{ $segment['href'] }}" wire:navigate class="-mx-1 flex items-center gap-2 rounded px-1 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-brand-600 dark:hover:bg-zinc-800/50">
                    @else
                        <span class="flex items-center gap-2">
                    @endif
                        <span class="size-2.5 shrink-0 rounded-sm" style="background: var(--viz-series-{{ $segment['slot'] }})" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1 truncate text-zinc-700 dark:text-zinc-300">{{ $segment['label'] }}</span>
                        <span class="tabular-nums text-zinc-900 dark:text-zinc-100">{{ $segment['value'] }}</span>
                        <span class="w-10 text-end text-xs tabular-nums text-zinc-500">{{ $share($segment['value']) }}</span>
                    @if (isset($segment['href']))
                        </a>
                    @else
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</x-chart.frame>
