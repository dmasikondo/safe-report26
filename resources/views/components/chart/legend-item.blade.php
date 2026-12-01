{{--
    <x-chart.legend-item :slot-number="1" :label="__('New reports')" shape="line" />

    One legend entry: a coloured key beside text in the normal text colour, so
    identity never depends on coloured text.
--}}
@props(['slotNumber', 'label', 'shape' => 'square'])

<span class="inline-flex items-center gap-1.5">
    @if ($shape === 'line')
        <span class="inline-block h-0.5 w-4 rounded-full" style="background: var(--viz-series-{{ $slotNumber }})" aria-hidden="true"></span>
    @else
        <span class="inline-block size-2.5 rounded-sm" style="background: var(--viz-series-{{ $slotNumber }})" aria-hidden="true"></span>
    @endif
    {{ $label }}
</span>
