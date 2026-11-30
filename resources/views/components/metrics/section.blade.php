{{--
    <x-metrics.section :title="__('Reports')" :description="…" :export="route('staff.metrics.export', [...])">
        …stats and charts…
    </x-metrics.section>

    A titled block of metrics with an optional CSV download for its numbers.
--}}
@props(['title', 'description' => null, 'export' => null])

<section {{ $attributes->class('flex flex-col gap-4 print:break-inside-avoid') }}>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="lg" level="2">{{ $title }}</flux:heading>
            @if ($description)
                <flux:text class="mt-1 text-sm">{{ $description }}</flux:text>
            @endif
        </div>
        @if ($export)
            <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="$export" class="print:hidden">{{ __('CSV') }}</flux:button>
        @endif
    </div>

    {{ $slot }}
</section>
