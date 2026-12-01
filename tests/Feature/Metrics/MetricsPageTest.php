<?php

namespace Tests\Feature\Metrics;

use App\Enums\ReportCategoryEnum;
use App\Enums\ReportStatusEnum;
use App\Enums\RoleEnum;
use App\Models\Report;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MetricsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $teamInvestigator;

    private User $otherSupervisor;

    private User $otherInvestigator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-18 12:00'));

        $this->admin = User::factory()->withRole(RoleEnum::ADMIN)->create();
        $this->supervisor = User::factory()->withRole(RoleEnum::SUPERVISOR)->create(['first_name' => 'Rudo', 'last_name' => 'Chari']);
        $this->teamInvestigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create(['first_name' => 'Farai', 'last_name' => 'Ncube', 'supervisor_id' => $this->supervisor->id]);
        $this->otherSupervisor = User::factory()->withRole(RoleEnum::SUPERVISOR)->create(['first_name' => 'Tendai', 'last_name' => 'Moyo']);
        $this->otherInvestigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create(['first_name' => 'Chipo', 'last_name' => 'Dube', 'supervisor_id' => $this->otherSupervisor->id]);

        Report::factory()->assignedTo($this->teamInvestigator)->count(2)->create(['category' => ReportCategoryEnum::cases()[0]]);
        Report::factory()->assignedTo($this->otherInvestigator)->count(3)->create(['category' => ReportCategoryEnum::cases()[1]]);
    }

    public function test_everyone_who_handles_cases_can_open_metrics_from_the_sidebar(): void
    {
        foreach ([$this->admin, $this->supervisor, $this->teamInvestigator] as $user) {
            $this->actingAs($user)
                ->get(route('staff.metrics'))
                ->assertOk()
                ->assertSee(route('staff.metrics'), false);
        }

        $this->actingAs(User::factory()->create())->get(route('staff.metrics'))->assertForbidden();
    }

    public function test_admins_see_the_whole_organisation_in_tabs(): void
    {
        $this->actingAs($this->admin);

        $page = Livewire::test('pages::staff.metrics.index')
            ->assertSee('Whole organisation')
            ->assertSee('Overview')
            ->assertSee('New reports and resolved over time');

        $this->assertSame(5, $page->instance()->scope->caseMetrics()->received());

        $page->call('showView', 'teams')
            ->assertSee('Team performance')
            ->assertSee('Rudo Chari')
            ->assertSee('Tendai Moyo')
            ->call('showView', 'staff')
            ->assertSee('Active staff by role')
            ->assertSee(route('staff.users.index', ['role' => 'investigator']), false)
            ->call('showView', 'nonsense')
            ->assertSet('view', 'overview');
    }

    public function test_supervisors_see_only_their_team_and_its_members(): void
    {
        $this->actingAs($this->supervisor);

        $page = Livewire::test('pages::staff.metrics.index')
            ->assertSee('Your team')
            ->assertSee('Team members')
            ->assertSee('Farai Ncube')
            ->assertDontSee('Chipo Dube')
            ->assertDontSee('Tendai Moyo')
            ->assertDontSee('Team performance');

        $this->assertSame(2, $page->instance()->scope->caseMetrics()->received());
    }

    public function test_investigators_see_their_own_numbers_and_only_averages_for_others(): void
    {
        $this->actingAs($this->teamInvestigator);

        $page = Livewire::test('pages::staff.metrics.index')
            ->assertSee('Your performance')
            ->assertSee('How your resolution time compares')
            ->assertDontSee('Team members')
            ->assertDontSee('Chipo Dube');

        $this->assertSame(2, $page->instance()->scope->caseMetrics()->received());
    }

    public function test_the_period_is_kept_in_the_url_and_chart_links_carry_it(): void
    {
        $this->actingAs($this->admin);

        Livewire::withQueryParams(['period' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30'])
            ->test('pages::staff.metrics.index')
            ->assertSee('1 – 30 Nov 2026')
            ->assertSee('compared with 2 – 31 Oct 2026')
            ->call('showView', 'reports')
            ->assertSee(e(route('staff.reports.index', ['category' => ReportCategoryEnum::cases()[0]->value, 'from' => '2026-11-01', 'to' => '2026-11-30'])), false);

        Livewire::test('pages::staff.metrics.index')
            ->set('period', 'custom')
            ->assertSet('from', '2026-11-01')
            ->assertSet('to', '2026-11-30')
            ->set('period', 'last_month')
            ->assertSet('from', '')
            ->assertSee('1 – 31 Oct 2026');
    }

    public function test_resolved_cases_show_in_the_overview(): void
    {
        $report = Report::factory()->assignedTo($this->teamInvestigator)->withStatus(ReportStatusEnum::INVESTIGATING)->create();
        $report->transitionTo(ReportStatusEnum::RESOLVED, $this->teamInvestigator, 'Done.');

        $this->actingAs($this->admin);

        $metrics = Livewire::test('pages::staff.metrics.index')->instance()->scope->caseMetrics();

        $this->assertSame(1, $metrics->finished());
        $this->assertSame(['current' => 1, 'previous' => 0, 'change' => 1.0], $metrics->compare('finished'));
    }
}
