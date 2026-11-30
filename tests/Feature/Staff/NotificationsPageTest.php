<?php

namespace Tests\Feature\Staff;

use App\Enums\ReportStatusEnum;
use App\Enums\RoleEnum;
use App\Models\Report;
use App\Models\User;
use App\Notifications\CaseAssignedNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_unread_notifications_are_listed_with_the_cases_current_status(): void
    {
        $investigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create();
        $unreadCase = Report::factory()->assignedTo($investigator)->withStatus(ReportStatusEnum::INVESTIGATING)->create();
        $readCase = Report::factory()->assignedTo($investigator)->create();
        $investigator->notify(new CaseAssignedNotification($unreadCase, $investigator));
        $investigator->notify(new CaseAssignedNotification($readCase, $investigator));
        $investigator->notifications()->where('data->report_uuid', $readCase->uuid)->first()->markAsRead();

        $this->actingAs($investigator);

        Livewire::test('pages::staff.notifications.index')
            ->assertSee("Case {$unreadCase->reference}")
            ->assertSee('Now Investigating')
            ->assertDontSee("Case {$readCase->reference}")
            ->set('filter', 'all')
            ->assertSee("Case {$readCase->reference}");
    }

    public function test_the_sidebar_links_to_notifications_with_the_unread_count(): void
    {
        $investigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create();
        $report = Report::factory()->assignedTo($investigator)->create();
        $investigator->notify(new CaseAssignedNotification($report, $investigator));

        $this->actingAs($investigator)
            ->get(route('staff.notifications.index'))
            ->assertOk()
            ->assertSee(route('staff.notifications.index'), false)
            ->assertSeeInOrder(['Notifications', '1']);
    }

    public function test_a_notification_can_be_marked_read_without_opening_it(): void
    {
        $investigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create();
        $report = Report::factory()->assignedTo($investigator)->create();
        $investigator->notify(new CaseAssignedNotification($report, $investigator));
        $notification = $investigator->notifications()->first();

        $this->actingAs($investigator);

        Livewire::test('pages::staff.notifications.index')
            ->call('markRead', $notification->id)
            ->assertSee("You're all caught up.");

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_another_users_notification_cannot_be_marked_read(): void
    {
        $investigator = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create();
        $colleague = User::factory()->withRole(RoleEnum::INVESTIGATOR)->create();
        $report = Report::factory()->assignedTo($investigator)->create();
        $investigator->notify(new CaseAssignedNotification($report, $investigator));
        $notification = $investigator->notifications()->first();

        $this->actingAs($colleague);

        Livewire::test('pages::staff.notifications.index')
            ->call('markRead', $notification->id)
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }
}
