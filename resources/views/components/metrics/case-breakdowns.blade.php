{{--
    <x-metrics.case-breakdowns :scope="$this->scope" :dimensions="[MetricDimensionEnum::STATUS, MetricDimensionEnum::CATEGORY]" />

    Cases received in the period broken down by each given dimension: status
    as a donut (parts of one whole, colours fixed per status), the rest as
    bars. Every part links to the reports list showing those cases.
--}}
@props(['scope', 'dimensions'])

@use('App\Enums\MetricDimensionEnum')
@use('App\Enums\ReportStatusEnum')

@php
    $metrics = $scope->caseMetrics();
    $statusSlots = array_flip(array_map(fn (ReportStatusEnum $status): string => $status->value, ReportStatusEnum::cases()));
    $empty = __('No cases were received in this period.');
@endphp

<div class="grid gap-4 lg:grid-cols-2">
    @foreach ($dimensions as $dimension)
        @php $rows = $metrics->breakdown($dimension); @endphp
        <flux:card wire:key="breakdown-{{ $dimension->value }}">
            @if ($dimension === MetricDimensionEnum::STATUS)
                <x-chart.donut
                    :title="__('Received cases by current status')"
                    :segments="array_map(fn (array $row): array => [
                        'label' => $row['label'],
                        'value' => $row['count'],
                        'slot' => ($statusSlots[$row['value']] ?? 7) + 1,
                        'href' => $row['filter'] ? $scope->reportsUrl($row['filter']) : null,
                    ], $rows)"
                    :total-label="__('cases')"
                    :empty-message="$empty"
                />
            @else
                <x-chart.bars
                    :title="__('Received cases by :dimension', ['dimension' => mb_strtolower($dimension->label())])"
                    :series="[__('Cases')]"
                    :rows="array_map(fn (array $row): array => [
                        'label' => $row['label'],
                        'values' => [$row['count']],
                        'href' => $row['filter'] ? $scope->reportsUrl($row['filter']) : null,
                    ], $rows)"
                    :empty-message="$empty"
                />
            @endif
        </flux:card>
    @endforeach
</div>
