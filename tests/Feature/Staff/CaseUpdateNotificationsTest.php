<?php

namespace Tests\Feature\Staff;

use App\Enums\ReportActivityTypeEnum;
use App\Enums\ReportStatusEnum;
use App\Enums\RoleEnum;
use App\Events\CaseUpdated;
use App\Models\Report;
use App\Models\User;
use App\Notifications\CaseAssignedNotification;
use App\Notifications\CaseStatusChangedNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CaseUpdateNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_status_assignment_and_priority_changes_each_dispatch_case_updated(): void
    {
        Event::fake([CaseUpdated::class]);

        $supervisor = User::factory()->withRole(RoleEnum::SUPERVISOR)->create();
        $investigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create();
        $report = Report::factory()->withStatus(ReportStatusEnum::RECEIVED)->create();

        $report->assignTo($investigator, $supervisor);
        $report->transitionTo(ReportStatusEnum::UNDER_REVIEW, $investigator);
        $report->changePriority(3, $supervisor);

        foreach ([ReportActivityTypeEnum::ASSIGNED, ReportActivityTypeEnum::STATUS_CHANGED, ReportActivityTypeEnum::PRIORITY_CHANGED] as $type) {
            Event::assertDispatched(CaseUpdated::class, fn (CaseUpdated $event): bool => $event->report->is($report)
                && $event->activity->type === $type);
        }
    }

    public function test_the_supervisor_is_told_when_their_investigator_moves_a_case_on(): void
    {
        Notification::fake();

        [$supervisor, $investigator] = $this->team();
        $report = Report::factory()->assignedTo($investigator)->withStatus(ReportStatusEnum::UNDER_REVIEW)->create();

        $report->transitionTo(ReportStatusEnum::INVESTIGATING, $investigator);

        Notification::assertSentTo($supervisor, CaseStatusChangedNotification::class, function (CaseStatusChangedNotification $notification) use ($supervisor, $report): bool {
            $message = $notification->toArray($supervisor)['message'];

            return str_contains($message, $report->reference)
                && str_contains($message, 'from Under Review to Investigating')
                && ! str_contains($message, $report->subject);
        });
        Notification::assertNotSentTo($investigator, CaseStatusChangedNotification::class);
    }

    public function test_the_assignee_is_told_when_their_supervisor_closes_the_case(): void
    {
        Notification::fake();

        [$supervisor, $investigator] = $this->team();
        $report = Report::factory()->assignedTo($investigator)->withStatus(ReportStatusEnum::INVESTIGATING)->create();

        $report->transitionTo(ReportStatusEnum::CLOSED, $supervisor, 'Duplicate of an earlier report.');

        Notification::assertSentTo($investigator, CaseStatusChangedNotification::class);
        Notification::assertNotSentTo($supervisor, CaseStatusChangedNotification::class);
    }

    public function test_nobody_is_told_about_a_case_being_received_or_about_unassigned_cases(): void
    {
        Notification::fake();

        [$supervisor, $investigator] = $this->team();
        $assigned = Report::factory()->assignedTo($investigator)->create();
        $unassigned = Report::factory()->withStatus(ReportStatusEnum::RECEIVED)->create();

        $assigned->transitionTo(ReportStatusEnum::RECEIVED, $investigator);
        $unassigned->transitionTo(ReportStatusEnum::CLOSED, $supervisor, 'Outside our remit.');

        Notification::assertNothingSent();
    }

    public function test_the_in_app_assignment_notice_is_stored_at_once_while_the_email_waits_for_the_queue(): void
    {
        config(['queue.default' => 'database']);
        [$supervisor, $investigator] = $this->team();
        $report = Report::factory()->withStatus(ReportStatusEnum::RECEIVED)->create();

        $report->assignTo($investigator, $supervisor);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $investigator->id,
            'type' => CaseAssignedNotification::class,
        ]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertStringContainsString(
            'CaseAssignedNotification',
            DB::table('jobs')->value('payload'),
        );
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function team(): array
    {
        $supervisor = User::factory()->withRole(RoleEnum::SUPERVISOR)->create();
        $investigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create(['supervisor_id' => $supervisor->id]);

        return [$supervisor, $investigator];
    }
}
