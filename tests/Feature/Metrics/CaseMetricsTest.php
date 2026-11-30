<?php

namespace Tests\Feature\Metrics;

use App\Enums\MetricDimensionEnum;
use App\Enums\ReportCategoryEnum;
use App\Enums\ReportStatusEnum;
use App\Enums\RoleEnum;
use App\Models\Report;
use App\Models\User;
use App\Support\Metrics\CaseMetrics;
use App\Support\Metrics\Period;
use App\Support\TeamCaseMetrics;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseMetricsTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    private User $first;

    private User $second;

    /** @var array<string, Report> */
    private array $cases = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->supervisor = User::factory()->withRole(RoleEnum::SUPERVISOR)->create();
        $this->first = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create(['supervisor_id' => $this->supervisor->id]);
        $this->second = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create(['supervisor_id' => $this->supervisor->id]);
        [$fraud, $theft] = ReportCategoryEnum::cases();

        // A: received in November, resolved four days after submission.
        $this->cases['a'] = $this->caseMovedThrough($this->first, '2026-11-02 09:00', $fraud, [
            ['2026-11-03 09:00', ReportStatusEnum::RECEIVED],
            ['2026-11-04 09:00', ReportStatusEnum::UNDER_REVIEW],
            ['2026-11-05 09:00', ReportStatusEnum::INVESTIGATING],
            ['2026-11-06 09:00', ReportStatusEnum::RESOLVED],
        ]);

        // B: closed, reopened and closed again in November: counted once, at its last close (12 days).
        $this->cases['b'] = $this->caseMovedThrough($this->first, '2026-11-05 09:00', $fraud, [
            ['2026-11-05 21:00', ReportStatusEnum::RECEIVED],
            ['2026-11-15 09:00', ReportStatusEnum::CLOSED],
            ['2026-11-16 09:00', ReportStatusEnum::UNDER_REVIEW],
            ['2026-11-17 09:00', ReportStatusEnum::CLOSED],
        ]);

        // C: received in November and still open, high priority.
        $this->cases['c'] = $this->caseMovedThrough($this->second, '2026-11-10 09:00', $theft, [
            ['2026-11-11 09:00', ReportStatusEnum::RECEIVED],
        ], priority: 3);

        // D: submitted in October, resolved in November (19 days).
        $this->cases['d'] = $this->caseMovedThrough($this->second, '2026-10-20 09:00', $theft, [
            ['2026-10-21 09:00', ReportStatusEnum::RECEIVED],
            ['2026-10-22 09:00', ReportStatusEnum::UNDER_REVIEW],
            ['2026-10-23 09:00', ReportStatusEnum::INVESTIGATING],
            ['2026-11-08 09:00', ReportStatusEnum::RESOLVED],
        ]);

        // E: submitted and closed in October.
        $this->cases['e'] = $this->caseMovedThrough($this->first, '2026-10-10 09:00', $fraud, [
            ['2026-10-12 09:00', ReportStatusEnum::CLOSED],
        ]);

        // Another team's case in November, outside the supervisor's scope.
        $this->caseMovedThrough(User::factory()->withRole(RoleEnum::INVESTIGATOR)->create(), '2026-11-12 09:00', $fraud, []);

        $this->travelTo(CarbonImmutable::parse('2026-11-18 12:00'));
    }

    public function test_received_resolved_and_rates_count_only_the_period(): void
    {
        $metrics = $this->teamMetrics();

        $this->assertSame(3, $metrics->received());
        $this->assertSame(3, $metrics->finished());
        $this->assertSame(100, $metrics->resolutionRate());
        $this->assertSame(12.0, $metrics->medianDaysToResolve());
        $this->assertSame(1.0, $metrics->medianDaysToPickUp());
        $this->assertSame(['open' => 1, 'high' => 1, 'stale' => 0], $metrics->snapshot());

        $everyone = new CaseMetrics(Report::query(), Period::preset('this_month'));
        $this->assertSame(4, $everyone->received());
    }

    public function test_comparison_with_the_previous_period(): void
    {
        $metrics = $this->teamMetrics();

        $this->assertSame(['current' => 3, 'previous' => 2, 'change' => 1.0], $metrics->compare('received'));
        $this->assertSame(['current' => 3, 'previous' => 1, 'change' => 2.0], $metrics->compare('finished'));
    }

    public function test_trend_counts_each_day(): void
    {
        $trend = $this->teamMetrics()->trend();

        $this->assertCount(30, $trend['labels']);
        $days = array_keys($trend['labels']);
        $receivedOn = array_combine($days, $trend['received']);
        $finishedOn = array_combine($days, $trend['finished']);

        $this->assertSame(1, $receivedOn['2026-11-02']);
        $this->assertSame(1, $receivedOn['2026-11-10']);
        $this->assertSame(3, array_sum($trend['received']));
        $this->assertSame(1, $finishedOn['2026-11-17']);
        $this->assertSame(0, $finishedOn['2026-11-15'], 'The first close of a reopened case is not counted.');
        $this->assertSame(3, array_sum($trend['finished']));
    }

    public function test_breakdowns_label_count_and_link_each_value(): void
    {
        $metrics = $this->teamMetrics();
        [$fraud, $theft] = ReportCategoryEnum::cases();

        $categories = $metrics->breakdown(MetricDimensionEnum::CATEGORY);
        $this->assertSame([$fraud->label(), $theft->label()], array_column($categories, 'label'));
        $this->assertSame([2, 1], array_column($categories, 'count'));
        $this->assertSame(['category' => $fraud->value], $categories[0]['filter']);

        $priorities = $metrics->breakdown(MetricDimensionEnum::PRIORITY);
        $this->assertSame(['High', 'Medium'], array_column($priorities, 'label'));

        $statuses = $metrics->breakdown(MetricDimensionEnum::STATUS);
        $this->assertSame(['Received', 'Resolved', 'Closed'], array_column($statuses, 'label'));
    }

    public function test_performance_per_member_and_per_team(): void
    {
        $metrics = $this->teamMetrics();

        $perMember = $metrics->byGroup('reports.assigned_to');
        $this->assertSame(['received' => 2, 'finished' => 2, 'resolution_rate' => 100, 'days_to_resolve' => 8.0, 'open' => 0, 'stale' => 0], $perMember[$this->first->id]);
        $this->assertSame(['received' => 1, 'finished' => 1, 'resolution_rate' => 100, 'days_to_resolve' => 19.0, 'open' => 1, 'stale' => 0], $perMember[$this->second->id]);

        $perTeam = (new CaseMetrics(Report::query(), Period::preset('this_month')))->byGroup(TeamCaseMetrics::TEAM_OF);
        $this->assertSame(3, $perTeam[$this->supervisor->id]['received']);
        $this->assertSame(3, $perTeam[$this->supervisor->id]['finished']);
    }

    private function teamMetrics(): CaseMetrics
    {
        return new CaseMetrics(Report::query()->visibleTo($this->supervisor), Period::preset('this_month'));
    }

    /**
     * @param  array<int, array{0: string, 1: ReportStatusEnum}>  $steps
     */
    private function caseMovedThrough(User $assignee, string $submittedAt, ReportCategoryEnum $category, array $steps, int $priority = 2): Report
    {
        $this->travelTo(CarbonImmutable::parse($submittedAt));
        $report = Report::factory()->assignedTo($assignee)->create(['category' => $category, 'priority' => $priority]);

        foreach ($steps as [$at, $status]) {
            $this->travelTo(CarbonImmutable::parse($at));
            $report->transitionTo($status, $assignee, 'Test step.');
        }

        $this->travelBack();

        return $report;
    }
}
