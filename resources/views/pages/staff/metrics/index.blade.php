<?php

use App\Enums\MetricDimensionEnum;
use App\Models\Report;
use App\Support\Metrics\MetricsScope;
use App\Support\Metrics\Period;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Metrics')] class extends Component {
    /** A Period preset, or "custom" with from/to. */
    #[Url]
    public string $period = Period::DEFAULT_PRESET;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /** Administrators' tab: overview | reports | teams | staff. */
    #[Url]
    public string $view = 'overview';

    private const VIEWS = ['overview', 'reports', 'teams', 'staff'];

    public function mount(): void
    {
        $this->authorize('viewAny', Report::class);

        if (! in_array($this->view, self::VIEWS, true)) {
            $this->view = 'overview';
        }
    }

    /**
     * Choosing "Custom range" starts from the range already on screen, so the
     * date fields are never blank.
     */
    public function updatedPeriod(): void
    {
        if ($this->period === 'custom' && ($this->from === '' || $this->to === '')) {
            ['from' => $this->from, 'to' => $this->to] = Period::preset(Period::DEFAULT_PRESET)->rangeParams();
        }

        if ($this->period !== 'custom') {
            $this->from = '';
            $this->to = '';
        }
    }

    public function showView(string $view): void
    {
        $this->view = in_array($view, self::VIEWS, true) ? $view : 'overview';
    }

    #[Computed]
    public function range(): Period
    {
        return Period::fromInput($this->period, $this->from, $this->to);
    }

    #[Computed]
    public function scope(): MetricsScope
    {
        return new MetricsScope(auth()->user(), $this->range);
    }

    /**
     * New reports vs resolved bars for teams or people, leaving out those with
     * nothing in the period (they still appear in the table).
     *
     * @param  array<int, array{label: string, href: ?string, metrics: array<string, int|float|null>}>  $rows
     * @return array<int, array{label: string, values: array<int, int>, href: ?string}>
     */
    public function activityBars(array $rows): array
    {
        return array_values(array_map(
            fn (array $row): array => [
                'label' => $row['label'],
                'values' => [$row['metrics']['received'], $row['metrics']['finished']],
                'href' => $row['href'],
            ],
            array_filter($rows, fn (array $row): bool => $row['metrics']['received'] > 0 || $row['metrics']['finished'] > 0),
        ));
    }

    /**
     * A CSV download for one section, over the period on screen.
     */
    public function exportUrl(string $section): string
    {
        return route('staff.metrics.export', ['section' => $section, ...$this->range->queryParams()]);
    }
}; ?>

@php
    $scope = $this->scope;
    $isOrganisation = $scope->level === App\Support\Metrics\MetricsScope::ORGANISATION;
    $tabs = [
        'overview' => __('Overview'),
        'reports' => __('Reports'),
        'teams' => __('Teams'),
        'staff' => __('Staff'),
    ];
@endphp

<div class="flex flex-col gap-6">
    {{-- Print-only heading: what and when this printout covers --}}
    <div class="hidden print:block">
        <p class="text-xs text-zinc-500">{{ config('app.name') }} · {{ __('Printed :date', ['date' => now()->format('j M Y, H:i')]) }}</p>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Metrics') }}</flux:heading>
            <flux:text class="mt-1">
                {{ $scope->title() }} · {{ $this->range->label() }}
                <span class="text-zinc-400">· {{ __('compared with :previous', ['previous' => $this->range->previous()->label()]) }}</span>
            </flux:text>
        </div>

        <div class="flex flex-wrap items-end gap-2 print:hidden">
            <flux:select wire:model.live="period" size="sm" class="w-44" :aria-label="__('Period')">
                @foreach (App\Support\Metrics\Period::PRESETS as $preset)
                    <flux:select.option wire:key="preset-{{ $preset }}" :value="$preset">{{ App\Support\Metrics\Period::presetLabel($preset) }}</flux:select.option>
                @endforeach
            </flux:select>

            @if ($period === 'custom')
                <flux:input type="date" wire:model.live.blur="from" size="sm" class="w-40" :aria-label="__('From')" :max="$to ?: null" />
                <flux:input type="date" wire:model.live.blur="to" size="sm" class="w-40" :aria-label="__('To')" :min="$from ?: null" />
            @endif

            <flux:button size="sm" icon="printer" x-on:click="window.print()">{{ __('Print') }}</flux:button>
        </div>
    </div>

    <details class="rounded-lg border border-zinc-200 px-4 py-2 text-sm dark:border-zinc-700 print:hidden">
        <summary class="cursor-pointer text-zinc-600 dark:text-zinc-400">{{ __('How these numbers are counted') }}</summary>
        <ul class="mt-2 list-disc space-y-1 ps-5 text-zinc-600 dark:text-zinc-400">
            <li>{{ __('New reports: every report submitted during the period, whatever its status now. (The status "Received" means a case handler has opened the report.)') }}</li>
            <li>{{ __('Resolved or closed: cases that moved to Resolved or Closed during the period, each counted once even if reopened.') }}</li>
            <li>{{ __('Resolution rate: resolved or closed as a share of new reports in the same period, so it can pass 100% when older cases are cleared.') }}</li>
            <li>{{ __('Median days: the middle value, so one very slow case does not distort it.') }}</li>
            <li>{{ __('Right now: counts as they stand today, whatever period is chosen.') }}</li>
            <li>{{ __('Green and red show whether a change or a difference from the average is good or bad for that measure.') }}</li>
        </ul>
    </details>

    @if ($isOrganisation)
        <nav aria-label="{{ __('Metrics sections') }}" class="flex flex-wrap gap-1 border-b border-zinc-200 dark:border-zinc-700 print:hidden">
            @foreach ($tabs as $tab => $tabLabel)
                <a
                    wire:key="tab-{{ $tab }}"
                    href="{{ route('staff.metrics', ['view' => $tab, ...$this->range->queryParams()]) }}"
                    wire:click.prevent="showView('{{ $tab }}')"
                    @if ($view === $tab) aria-current="page" @endif
                    @class([
                        '-mb-px border-b-2 px-3 py-2 text-sm font-medium transition',
                        'border-brand-600 text-zinc-900 dark:text-zinc-100' => $view === $tab,
                        'border-transparent text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200' => $view !== $tab,
                    ])
                >{{ $tabLabel }}</a>
            @endforeach
        </nav>
        <div class="hidden print:block"><flux:heading size="lg">{{ $tabs[$view] }}</flux:heading></div>
    @endif

    <div class="flex flex-col gap-8" wire:loading.class="opacity-60" wire:target="period,from,to,showView">
        {{-- ── Administrators ─────────────────────────────────────────── --}}
        @if ($isOrganisation)
            @if ($view === 'overview')
                <x-metrics.section :title="__('Cases')" :export="$this->exportUrl('overview')">
                    <x-metrics.case-overview :scope="$scope" />
                </x-metrics.section>

                <x-metrics.section :title="__('What came in')" :export="$this->exportUrl('reports')">
                    <x-metrics.case-breakdowns :scope="$scope" :dimensions="[MetricDimensionEnum::STATUS, MetricDimensionEnum::CATEGORY]" />
                </x-metrics.section>
            @elseif ($view === 'reports')
                <x-metrics.section
                    :title="__('New reports')"
                    :description="__('Every report submitted in the period. Select a bar or a status to open those cases.')"
                    :export="$this->exportUrl('reports')"
                >
                    <x-metrics.case-breakdowns
                        :scope="$scope"
                        :dimensions="[MetricDimensionEnum::STATUS, MetricDimensionEnum::CATEGORY, MetricDimensionEnum::PRIORITY, MetricDimensionEnum::DEPARTMENT]"
                    />
                </x-metrics.section>
            @elseif ($view === 'teams')
                @php $teamRows = $scope->teamRows(); @endphp
                <x-metrics.section
                    :title="__('Team performance')"
                    :description="__('Cases held by each supervisor and the investigators in their team. Green beats the average team, red trails it.')"
                    :export="$this->exportUrl('teams')"
                >
                    @if ($teamRows === [])
                        <flux:text>{{ __('There are no active supervisors yet.') }}</flux:text>
                    @else
                        <flux:card>
                            <x-chart.bars
                                :title="__('New reports and resolved per team')"
                                :series="[__('New reports'), __('Resolved or closed')]"
                                :rows="$this->activityBars($teamRows)"
                                :empty-message="__('No team had new reports or resolved cases in this period.')"
                            />
                        </flux:card>
                        <flux:card>
                            <x-metrics.group-table :rows="$teamRows" :heading="__('Team')" />
                        </flux:card>
                    @endif
                </x-metrics.section>
            @else
                @php
                    $staff = $scope->staffMetrics();
                    $totals = $staff->totals();
                    $activity = $staff->activity();
                @endphp
                <x-metrics.section :title="__('Staff')" :export="$this->exportUrl('staff')">
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                        <x-metrics.stat :label="__('Active staff')" :value="$totals['active']" :href="route('staff.users.index')" />
                        <x-metrics.stat :label="__('Deactivated')" :value="$totals['inactive']" />
                        <x-metrics.stat :label="__('Last signed in this period')" :value="$activity['signed_in']" :hint="__('Staff whose most recent sign-in falls in the period.')" />
                        <x-metrics.stat :label="__('Never signed in')" :value="$activity['never_signed_in']" :hint="__('Active accounts that have not signed in yet.')" />
                        <x-metrics.stat :label="__('New accounts')" :value="$activity['new_accounts']" :hint="__('Accounts created in the period.')" />
                        <x-metrics.stat
                            :label="__('Investigators without a supervisor')"
                            :value="$activity['without_supervisor']"
                            :href="route('staff.teams.index').'#unassigned'"
                            :class="$activity['without_supervisor'] > 0 ? 'ring-1 ring-amber-400' : ''"
                        />
                    </div>

                    <div class="grid gap-4 lg:grid-cols-3">
                        <flux:card>
                            <x-chart.donut
                                :title="__('Accounts by status')"
                                :segments="[
                                    ['label' => __('Active'), 'value' => $totals['active'], 'slot' => 1],
                                    ['label' => __('Deactivated'), 'value' => $totals['inactive'], 'slot' => 2],
                                ]"
                                :total-label="__('accounts')"
                            />
                        </flux:card>
                        <flux:card>
                            <x-chart.bars
                                :title="__('Active staff by role')"
                                :series="[__('Staff')]"
                                :rows="array_map(fn (array $row): array => [
                                    'label' => $row['label'],
                                    'values' => [$row['count']],
                                    'href' => route('staff.users.index', ['role' => $row['role']->value]),
                                ], $staff->byRole())"
                            />
                        </flux:card>
                        <flux:card>
                            <x-chart.bars
                                :title="__('Active staff by department')"
                                :series="[__('Staff')]"
                                :rows="array_map(fn (array $row): array => ['label' => $row['label'], 'values' => [$row['count']]], $staff->byDepartment())"
                            />
                        </flux:card>
                    </div>
                </x-metrics.section>
            @endif

        {{-- ── Team supervisors ───────────────────────────────────────── --}}
        @elseif ($scope->level === App\Support\Metrics\MetricsScope::TEAM)
            @php $memberRows = $scope->memberRows(); @endphp
            <x-metrics.section :title="__('Team cases')" :export="$this->exportUrl('overview')">
                <x-metrics.case-overview :scope="$scope" />
            </x-metrics.section>

            <x-metrics.section
                :title="__('Team members')"
                :description="__('You and each investigator in your team. Green beats the team average, red trails it.')"
                :export="$this->exportUrl('members')"
            >
                <flux:card>
                    <x-chart.bars
                        :title="__('New reports and resolved per person')"
                        :series="[__('New reports'), __('Resolved or closed')]"
                        :rows="$this->activityBars($memberRows)"
                        :description="__('People with no new reports or resolved cases in the period are listed in the table below.')"
                        :empty-message="__('Nobody in your team had new reports or resolved cases in this period.')"
                    />
                </flux:card>
                <flux:card>
                    <x-metrics.group-table :rows="$memberRows" :heading="__('Person')" />
                </flux:card>
            </x-metrics.section>

            <x-metrics.section :title="__('What came in')" :export="$this->exportUrl('reports')">
                <x-metrics.case-breakdowns :scope="$scope" :dimensions="[MetricDimensionEnum::STATUS, MetricDimensionEnum::CATEGORY]" />
            </x-metrics.section>

        {{-- ── Investigators ──────────────────────────────────────────── --}}
        @else
            @php $resolveTimes = $scope->resolveTimeComparison(); @endphp
            <x-metrics.section :title="__('Your performance')" :export="$this->exportUrl('overview')">
                <x-metrics.case-overview :scope="$scope" />
            </x-metrics.section>

            <x-metrics.section
                :title="__('How your resolution time compares')"
                :description="__('Median days from submission to resolved or closed, for cases finished in this period. Lower is faster.')"
            >
                <flux:card>
                    <x-chart.bars
                        :title="__('Median days to resolve')"
                        :series="[__('Days')]"
                        :rows="array_values(array_filter([
                            ['label' => __('You'), 'values' => [$resolveTimes['you'] ?? 0], 'shown' => $resolveTimes['you'] !== null],
                            ['label' => __('Your team'), 'values' => [$resolveTimes['team'] ?? 0], 'shown' => $resolveTimes['team'] !== null],
                            ['label' => __('Whole organisation'), 'values' => [$resolveTimes['organisation'] ?? 0], 'shown' => $resolveTimes['organisation'] !== null],
                        ], fn (array $row): bool => $row['shown']))"
                        :empty-message="__('No cases were resolved or closed in this period.')"
                    />
                </flux:card>
            </x-metrics.section>

            <x-metrics.section :title="__('Your cases')" :export="$this->exportUrl('reports')">
                <x-metrics.case-breakdowns :scope="$scope" :dimensions="[MetricDimensionEnum::STATUS, MetricDimensionEnum::CATEGORY]" />
            </x-metrics.section>
        @endif
    </div>
</div>
