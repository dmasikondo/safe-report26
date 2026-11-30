<?php

namespace App\Support;

use App\Enums\CaseScopeEnum;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Case numbers for each supervisor's team, and how each team compares with
 * the average team.
 *
 * A team's cases are those assigned to the supervisor or to an investigator
 * currently in their team, so moving an investigator moves their caseload too.
 */
class TeamCaseMetrics
{
    /** Metrics where a higher number is good. */
    private const HIGHER_IS_BETTER = ['finished', 'finish_rate'];

    /** Metrics where a lower number is good. */
    private const LOWER_IS_BETTER = ['high', 'stale', 'open_per_investigator'];

    /**
     * Metrics per team, keyed by supervisor id.
     *
     * @var array<int, array{total: int, open: int, high: int, stale: int, finished: int, finish_rate: ?int, open_per_investigator: ?float}>
     */
    private array $teams = [];

    /**
     * @param  Collection<int, User>  $supervisors  with team_count loaded (active investigators)
     */
    public function __construct(Collection $supervisors)
    {
        $supervisorIds = $supervisors->pluck('id')->all();

        $counts = [
            'total' => $this->countPerTeam(CaseScopeEnum::ALL, $supervisorIds),
            'open' => $this->countPerTeam(CaseScopeEnum::OPEN, $supervisorIds),
            'high' => $this->countPerTeam(CaseScopeEnum::HIGH_PRIORITY, $supervisorIds),
            'stale' => $this->countPerTeam(CaseScopeEnum::STALE, $supervisorIds),
            'finished' => $this->countPerTeam(CaseScopeEnum::FINISHED, $supervisorIds),
        ];

        foreach ($supervisors as $supervisor) {
            $metrics = array_map(fn (array $perTeam): int => $perTeam[$supervisor->id] ?? 0, $counts);

            $this->teams[$supervisor->id] = [
                ...$metrics,
                'finish_rate' => $metrics['total'] > 0 ? (int) round($metrics['finished'] / $metrics['total'] * 100) : null,
                'open_per_investigator' => $supervisor->team_count > 0 ? round($metrics['open'] / $supervisor->team_count, 1) : null,
            ];
        }
    }

    /**
     * @return array{total: int, open: int, high: int, stale: int, finished: int, finish_rate: ?int, open_per_investigator: ?float}
     */
    public function forTeam(User $supervisor): array
    {
        return $this->teams[$supervisor->id];
    }

    /**
     * The average team's value for a metric, ignoring teams where it does not
     * apply (no cases yet, or no investigators). Null when no team has a value.
     */
    public function average(string $metric): ?float
    {
        $values = array_filter(array_column($this->teams, $metric), fn ($value): bool => $value !== null);

        return $values === [] ? null : round(array_sum($values) / count($values), 1);
    }

    /**
     * Totals across every team.
     *
     * @return array{total: int, open: int, high: int, stale: int, finished: int, finish_rate: ?int}
     */
    public function overall(): array
    {
        $sums = [];

        foreach (['total', 'open', 'high', 'stale', 'finished'] as $metric) {
            $sums[$metric] = array_sum(array_column($this->teams, $metric));
        }

        return [
            ...$sums,
            'finish_rate' => $sums['total'] > 0 ? (int) round($sums['finished'] / $sums['total'] * 100) : null,
        ];
    }

    /**
     * How a team's value compares with the average team: 'better', 'worse',
     * or 'neutral' (same as average, a metric with no better direction, or
     * nothing to compare with).
     *
     * @return 'better'|'worse'|'neutral'
     */
    public function standing(string $metric, int|float|null $value): string
    {
        $average = $this->average($metric);

        if ($value === null || $average === null || (float) $value === $average) {
            return 'neutral';
        }

        if (in_array($metric, self::HIGHER_IS_BETTER, true)) {
            return $value > $average ? 'better' : 'worse';
        }

        if (in_array($metric, self::LOWER_IS_BETTER, true)) {
            return $value < $average ? 'better' : 'worse';
        }

        return 'neutral';
    }

    /**
     * Whether there is more than one team, so comparisons mean something.
     */
    public function canCompare(): bool
    {
        return count($this->teams) > 1;
    }

    /**
     * A number for display: whole numbers without decimals, others to one place.
     */
    public static function format(int|float|null $value): string
    {
        if ($value === null) {
            return '—';
        }

        return rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
    }

    /**
     * Cases in one view, counted per team.
     *
     * @param  array<int, int>  $supervisorIds
     * @return array<int, int> keyed by supervisor id
     */
    private function countPerTeam(CaseScopeEnum $scope, array $supervisorIds): array
    {
        if ($supervisorIds === []) {
            return [];
        }

        // Investigators belong to their supervisor's team; a supervisor's own cases count for their own team.
        $teamOf = 'COALESCE(assignees.supervisor_id, assignees.id)';

        return $scope->apply($this->teamCases($teamOf, $supervisorIds))
            ->selectRaw("{$teamOf} as team_id, COUNT(*) as aggregate")
            ->groupByRaw($teamOf)
            ->toBase()
            ->get()
            ->pluck('aggregate', 'team_id')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * @param  array<int, int>  $supervisorIds
     * @return Builder<Report>
     */
    private function teamCases(string $teamOf, array $supervisorIds): Builder
    {
        return Report::query()
            ->join('users as assignees', 'assignees.id', '=', 'reports.assigned_to')
            ->whereIn(DB::raw($teamOf), $supervisorIds);
    }
}
