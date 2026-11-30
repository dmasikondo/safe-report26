<?php

namespace App\Support\Metrics;

use App\Enums\CaseScopeEnum;
use App\Enums\MetricDimensionEnum;
use App\Enums\ReportActivityTypeEnum;
use App\Enums\ReportStatusEnum;
use App\Models\Report;
use App\Models\ReportActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/**
 * Case numbers for one set of cases (everyone's, a team's, or one person's)
 * over a period: what came in, what was resolved or closed, how long that
 * took, how it trended, and how it breaks down.
 *
 * Grouping by day, week or month happens in PHP rather than SQL, so it works
 * the same on every database.
 */
class CaseMetrics
{
    /** Metrics that compare() can report on. */
    public const COMPARABLE = ['received', 'finished', 'resolution_rate', 'days_to_resolve', 'days_to_pick_up'];

    /** @var Collection<int, CarbonInterface>|null when each case was resolved or closed in the period, keyed by report id */
    private ?Collection $finishedAt = null;

    private ?int $received = null;

    /** The same cases over the previous period, for comparisons. */
    private ?self $previous = null;

    /**
     * @param  Builder<Report>  $cases  the cases in scope, e.g. Report::visibleTo($supervisor)
     */
    public function __construct(
        private readonly Builder $cases,
        public readonly Period $period,
    ) {}

    /**
     * Cases submitted during the period.
     */
    public function received(): int
    {
        return $this->received ??= $this->receivedQuery()->count();
    }

    /**
     * Cases that moved to Resolved or Closed during the period, each counted once.
     */
    public function finished(): int
    {
        return $this->finishedAt()->count();
    }

    /**
     * Resolved or closed as a percentage of received, or null when nothing came in.
     */
    public function resolutionRate(): ?int
    {
        $received = $this->received();

        return $received > 0 ? (int) round($this->finished() / $received * 100) : null;
    }

    /**
     * Median days from submission to being resolved or closed, for cases
     * resolved or closed in the period.
     */
    public function medianDaysToResolve(): ?float
    {
        return $this->medianDaysSinceSubmission($this->finishedAt());
    }

    /**
     * Median days from submission to being marked Received, for cases picked
     * up in the period.
     */
    public function medianDaysToPickUp(): ?float
    {
        $pickedUpAt = $this->statusReachedAt([ReportStatusEnum::RECEIVED], latest: false);

        return $this->medianDaysSinceSubmission($pickedUpAt);
    }

    /**
     * Counts as they stand now, regardless of the period.
     *
     * @return array{open: int, high: int, stale: int}
     */
    public function snapshot(): array
    {
        return [
            'open' => CaseScopeEnum::OPEN->apply(clone $this->cases)->count(),
            'high' => CaseScopeEnum::HIGH_PRIORITY->apply(clone $this->cases)->count(),
            'stale' => CaseScopeEnum::STALE->apply(clone $this->cases)->count(),
        ];
    }

    /**
     * A metric now and in the previous period of the same length.
     *
     * @return array{current: int|float|null, previous: int|float|null, change: int|float|null}
     */
    public function compare(string $metric): array
    {
        $this->previous ??= new self(clone $this->cases, $this->period->previous());

        $current = $this->value($metric);
        $before = $this->previous->value($metric);

        return [
            'current' => $current,
            'previous' => $before,
            'change' => $current === null || $before === null ? null : round($current - $before, 1),
        ];
    }

    /**
     * Received and resolved-or-closed counts per day, week or month.
     *
     * @return array{labels: array<string, string>, received: array<int, int>, finished: array<int, int>}
     */
    public function trend(): array
    {
        $labels = $this->period->buckets();
        $empty = array_fill_keys(array_keys($labels), 0);

        $received = $empty;
        foreach ($this->receivedQuery()->toBase()->pluck('reports.created_at') as $createdAt) {
            $bucket = $this->period->bucketFor(Date::parse($createdAt));
            if (array_key_exists($bucket, $received)) {
                $received[$bucket]++;
            }
        }

        $finished = $empty;
        foreach ($this->finishedAt() as $finishedAt) {
            $bucket = $this->period->bucketFor($finishedAt);
            if (array_key_exists($bucket, $finished)) {
                $finished[$bucket]++;
            }
        }

        return [
            'labels' => $labels,
            'received' => array_values($received),
            'finished' => array_values($finished),
        ];
    }

    /**
     * Cases received in the period, counted by a field.
     *
     * @return array<int, array{value: string, label: string, count: int, filter: array<string, string>|null}>
     */
    public function breakdown(MetricDimensionEnum $dimension): array
    {
        $counts = $this->receivedQuery()
            ->selectRaw("{$dimension->column()} as dimension_value, COUNT(*) as aggregate")
            ->groupBy($dimension->column())
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) $row->dimension_value => (int) $row->aggregate]);

        $labels = $dimension->labelsFor($counts->keys()->all());

        $rows = $counts->map(fn (int $count, string $value): array => [
            'value' => $value,
            'label' => $labels[$value] ?? $value,
            'count' => $count,
            'filter' => $dimension->listFilter($value),
        ])->values();

        $order = $dimension->fixedOrder();

        return ($order === null
            ? $rows->sortByDesc('count')
            : $rows->sortBy(fn (array $row): int => array_search($row['value'], $order, true) === false ? PHP_INT_MAX : array_search($row['value'], $order, true))
        )->values()->all();
    }

    /**
     * Performance per group of cases, e.g. per team (TeamCaseMetrics::TEAM_OF)
     * or per assignee (reports.assigned_to). Groups with no cases are left out.
     *
     * @return array<int, array{received: int, finished: int, resolution_rate: ?int, days_to_resolve: ?float, open: int, stale: int}>
     */
    public function byGroup(string $groupExpression): array
    {
        $countPerGroup = fn (Builder $query): Collection => $this->joinAssignees($query)
            ->selectRaw("{$groupExpression} as group_id, COUNT(*) as aggregate")
            ->groupByRaw($groupExpression)
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row): array => [(int) $row->group_id => (int) $row->aggregate]);

        $received = $countPerGroup($this->receivedQuery());
        $open = $countPerGroup(CaseScopeEnum::OPEN->apply(clone $this->cases));
        $stale = $countPerGroup(CaseScopeEnum::STALE->apply(clone $this->cases));

        $groupOfReport = $this->finishedAt()->isEmpty()
            ? collect()
            : $this->joinAssignees(clone $this->cases)
                ->whereIn('reports.id', $this->finishedAt()->keys())
                ->selectRaw("reports.id as report_id, {$groupExpression} as group_id")
                ->toBase()
                ->pluck('group_id', 'report_id');

        $finishedPerGroup = $this->finishedAt()
            ->filter(fn ($finishedAt, int $reportId): bool => $groupOfReport->has($reportId))
            ->groupBy(fn ($finishedAt, int $reportId): int => (int) $groupOfReport[$reportId], preserveKeys: true);

        $groups = [];

        foreach ($received->keys()->merge($open->keys())->merge($stale->keys())->merge($finishedPerGroup->keys())->unique() as $groupId) {
            $receivedCount = $received[$groupId] ?? 0;
            $finishedCount = $finishedPerGroup->has($groupId) ? $finishedPerGroup[$groupId]->count() : 0;

            $groups[$groupId] = [
                'received' => $receivedCount,
                'finished' => $finishedCount,
                'resolution_rate' => $receivedCount > 0 ? (int) round($finishedCount / $receivedCount * 100) : null,
                'days_to_resolve' => $finishedPerGroup->has($groupId) ? $this->medianDaysSinceSubmission($finishedPerGroup[$groupId]) : null,
                'open' => $open[$groupId] ?? 0,
                'stale' => $stale[$groupId] ?? 0,
            ];
        }

        return $groups;
    }

    /**
     * One metric by name, as used by compare().
     */
    public function value(string $metric): int|float|null
    {
        return match ($metric) {
            'received' => $this->received(),
            'finished' => $this->finished(),
            'resolution_rate' => $this->resolutionRate(),
            'days_to_resolve' => $this->medianDaysToResolve(),
            'days_to_pick_up' => $this->medianDaysToPickUp(),
        };
    }

    /**
     * @return Builder<Report>
     */
    private function receivedQuery(): Builder
    {
        return (clone $this->cases)->whereBetween('reports.created_at', [$this->period->from, $this->period->to]);
    }

    /**
     * @return Collection<int, CarbonInterface>
     */
    private function finishedAt(): Collection
    {
        return $this->finishedAt ??= $this->statusReachedAt([ReportStatusEnum::RESOLVED, ReportStatusEnum::CLOSED], latest: true);
    }

    /**
     * When cases in scope reached one of the statuses during the period,
     * keyed by report id. A case that got there more than once counts once,
     * at its latest (or first) time.
     *
     * @param  array<int, ReportStatusEnum>  $statuses
     * @return Collection<int, CarbonInterface>
     */
    private function statusReachedAt(array $statuses, bool $latest): Collection
    {
        $activities = ReportActivity::query()
            ->where('type', ReportActivityTypeEnum::STATUS_CHANGED)
            ->whereIn('to_value', array_map(fn (ReportStatusEnum $status): string => $status->value, $statuses))
            ->whereBetween('created_at', [$this->period->from, $this->period->to])
            ->whereIn('report_id', (clone $this->cases)->select('reports.id'))
            ->orderBy('created_at')
            ->orderBy('id')
            ->toBase()
            ->get(['report_id', 'created_at']);

        if (! $latest) {
            $activities = $activities->reverse();
        }

        // keyBy keeps the last row per report: the latest time, or the first when reversed.
        return $activities
            ->keyBy('report_id')
            ->map(fn ($activity): CarbonInterface => Date::parse($activity->created_at));
    }

    /**
     * @param  Collection<int, CarbonInterface>  $reachedAt  keyed by report id
     */
    private function medianDaysSinceSubmission(Collection $reachedAt): ?float
    {
        if ($reachedAt->isEmpty()) {
            return null;
        }

        $submittedAt = Report::query()->whereIn('id', $reachedAt->keys())->toBase()->pluck('created_at', 'id');

        $days = $reachedAt
            ->filter(fn ($moment, int $reportId): bool => $submittedAt->has($reportId))
            ->map(fn (CarbonInterface $moment, int $reportId): float => max(0, Date::parse($submittedAt[$reportId])->diffInSeconds($moment)) / 86400)
            ->sort()
            ->values();

        if ($days->isEmpty()) {
            return null;
        }

        $middle = intdiv($days->count(), 2);
        $median = $days->count() % 2 === 1 ? $days[$middle] : ($days[$middle - 1] + $days[$middle]) / 2;

        return round($median, 1);
    }

    /**
     * @param  Builder<Report>  $query
     * @return Builder<Report>
     */
    private function joinAssignees(Builder $query): Builder
    {
        return $query->join('users as assignees', 'assignees.id', '=', 'reports.assigned_to');
    }
}
