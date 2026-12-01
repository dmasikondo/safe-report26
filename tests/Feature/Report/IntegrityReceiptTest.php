<?php

namespace Tests\Feature\Report;

use App\Enums\ReportCategoryEnum;
use App\Enums\RoleEnum;
use App\Models\Report;
use App\Models\User;
use App\Support\Integrity\IntegrityChain;
use App\Support\ReportEncrypter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegrityReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function submittedReport(): Report
    {
        $this->post(route('report.store'), [
            'category' => ReportCategoryEnum::FRAUD->value,
            'subject' => 'Fraudulent procurement at state hospital',
            'body' => str_repeat('Supporting detail for the report. ', 5),
        ]);

        return Report::firstOrFail();
    }

    private function tamperWith(Report $report): void
    {
        DB::table('reports')->where('id', $report->id)->update([
            'body' => app(ReportEncrypter::class)->encryptString('Rewritten by someone with database access.'),
        ]);
    }

    public function test_the_confirmation_and_tracking_pages_show_the_same_receipt_code(): void
    {
        $report = $this->submittedReport();
        $receiptCode = app(IntegrityChain::class)->receiptFor($report)->receiptCode();

        $this->get(route('report.submitted', $report->tracking_token))
            ->assertOk()
            ->assertSee('Your receipt code')
            ->assertSee($receiptCode);

        $this->post(route('report.track.submit'), ['token' => $report->tracking_token])
            ->assertOk()
            ->assertSee($receiptCode)
            ->assertSee('data-integrity="passed"', false)
            ->assertSee('has not been changed since you submitted it');
    }

    public function test_the_tracking_page_warns_the_reporter_when_their_report_was_changed(): void
    {
        $report = $this->submittedReport();
        $this->tamperWith($report);

        $this->post(route('report.track.submit'), ['token' => $report->tracking_token])
            ->assertOk()
            ->assertSee('data-integrity="failed"', false)
            ->assertSee('We could not confirm that your report is unchanged')
            ->assertDontSee('data-integrity="passed"', false);
    }

    public function test_staff_see_whether_the_case_matches_its_seals(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->withRole(RoleEnum::ADMIN)->create();
        $report = $this->submittedReport();

        $this->actingAs($admin)->get(route('staff.reports.show', $report))
            ->assertOk()
            ->assertSee('Sealed · unchanged')
            ->assertDontSee('This case does not match its seals');

        $this->tamperWith($report);

        $this->actingAs($admin)->get(route('staff.reports.show', $report))
            ->assertOk()
            ->assertSee('Seal check failed')
            ->assertSee('The report submission sealed in #1 has been changed since it was sealed.');
    }
}
