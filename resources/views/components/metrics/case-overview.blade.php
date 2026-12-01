{{--
    <x-metrics.case-overview :scope="$this->scope" />

    Headline case numbers for a metrics scope (organisation, team or own
    cases): what came in and was resolved over the period, compared with the
    previous period, what stands open right now, and the trend over time.
--}}
@props(['scope'])

@php
    $metrics = $scope->caseMetrics();
    $snapshot = $metrics->snapshot();
    $trend = $metrics->trend();
@endphp

<div class="flex flex-col gap-4">
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        <x-metrics.stat
            :label="__('New reports')"
            metric="received"
            :comparison="$metrics->compare('received')"
            :href="$scope->reportsUrl()"
            :hint="__('Reports submitted during the period.')"
        />
        <x-metrics.stat
            :label="__('Resolved or closed')"
            metric="finished"
            :comparison="$metrics->compare('finished')"
            :hint="__('Cases that moved to Resolved or Closed during the period, each counted once.')"
        />
        <x-metrics.stat
            :label="__('Resolution rate')"
            metric="resolution_rate"
            unit="%"
            :comparison="$metrics->compare('resolution_rate')"
            :hint="__('Resolved or closed as a share of new reports in the period.')"
        />
        <x-metrics.stat
            :label="__('Median days to resolve')"
            metric="days_to_resolve"
            :comparison="$metrics->compare('days_to_resolve')"
            :hint="__('From submission to Resolved or Closed, for cases finished in the period.')"
        />
        <x-metrics.stat
            :label="__('Median days to pick up')"
            metric="days_to_pick_up"
            :comparison="$metrics->compare('days_to_pick_up')"
            :hint="__('From submission to Received, for cases picked up in the period.')"
        />
    </div>

    <div>
        <flux:heading size="sm" level="3" class="mb-2 text-zinc-500">{{ __('Right now') }}</flux:heading>
        <div class="grid grid-cols-3 gap-3">
            <x-metrics.stat :label="__('Open')" :value="$snapshot['open']" :href="$scope->reportsUrl(['status' => 'open'], withPeriod: false)" />
            <x-metrics.stat :label="__('High priority')" :value="$snapshot['high']" :href="$scope->reportsUrl(['status' => 'open', 'priority' => 3], withPeriod: false)" />
            <x-metrics.stat
                :label="App\Enums\CaseScopeEnum::STALE->label()"
                :value="$snapshot['stale']"
                :href="$scope->reportsUrl(['status' => 'stale'], withPeriod: false)"
                :class="$snapshot['stale'] > 0 ? 'ring-1 ring-amber-400' : ''"
            />
        </div>
    </div>

    <flux:card>
        <x-chart.trend
            :title="__('New reports and resolved over time')"
            :description="__('Per :unit', ['unit' => match ($scope->period->granularity()) { 'day' => __('day'), 'week' => __('week'), 'month' => __('month') }])"
            :labels="$trend['labels']"
            :series="[
                ['name' => __('New reports'), 'values' => $trend['received']],
                ['name' => __('Resolved or closed'), 'values' => $trend['finished']],
            ]"
            :empty-message="__('No new reports and nothing resolved in this period.')"
        />
    </flux:card>
</div>
