<?php

namespace Tests\Feature;

use App\Jobs\SendPayrollEmployeeReport;
use App\Models\User;
use App\Support\PayrollEmployeeDelivery;
use App\Support\PayrollMailSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollReportDeliveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function fixture(): array
    {
        Storage::fake('local');
        Queue::fake([SendPayrollEmployeeReport::class]);
        $employee = User::factory()->create();
        $periodId = DB::table('payroll_periods')->insertGetId(['name' => 'October payroll', 'frequency' => 'monthly', 'starts_on' => '2026-10-01', 'ends_on' => '2026-10-31', 'processing_on' => '2026-11-01', 'pay_on' => '2026-11-02', 'salary_month' => '2026-10', 'status' => 'finalized', 'rules' => '{}', 'generation' => 1, 'created_by' => $employee->id, 'finalized_at' => now()]);
        $recordId = DB::table('payroll_records')->insertGetId(['payroll_period_id' => $periodId, 'user_id' => $employee->id, 'generation' => 1, 'status' => 'finalized', 'finalized_at' => now(), 'payslip_path' => 'payslips/test.pdf', 'snapshot' => json_encode(['attendance' => ['days' => [['date' => '2026-10-01', 'status' => 'on_leave', 'paid_leave_units' => 5000, 'unpaid_leave_units' => 5000, 'approved_overtime_minutes' => 0]]]])]);
        Storage::disk('local')->put('payslips/test.pdf', '%PDF-private-own-slip');
        $record = DB::table('payroll_records')->find($recordId);
        app(PayrollEmployeeDelivery::class)->enqueue($record);

        return [$employee, $record, DB::table('payroll_deliveries')->value('id')];
    }

    public function test_employee_receives_only_own_pdf_and_finalized_attendance_leave_csv_once(): void
    {
        [$employee, $record, $id] = $this->fixture();
        User::factory()->create(['email' => 'another@example.test']);
        $service = app(PayrollEmployeeDelivery::class);
        $service->send($id);
        $service->enqueue($record);
        $service->send($id);
        $messages = Mail::getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $mail = $messages->first()->getOriginalMessage();
        $this->assertSame([$employee->email], array_map(fn ($address) => $address->getAddress(), $mail->getTo()));
        $this->assertSame([], $mail->getCc());
        $this->assertSame([], $mail->getBcc());
        $attachments = $mail->getAttachments();
        $this->assertCount(2, $attachments);
        $this->assertSame('%PDF-private-own-slip', $attachments[0]->getBody());
        $this->assertStringContainsString('2026-10-01,on_leave,0.5,0.5,0,0', $attachments[1]->getBody());
        $this->assertDatabaseCount('payroll_deliveries', 1);
        $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'accepted', 'attempts' => 1]);
    }

    public function test_drafts_stale_generations_and_inactive_employees_are_not_emailed(): void
    {
        foreach (['draft', 'generation', 'inactive'] as $case) {
            [$employee, $record, $id] = $this->fixture();
            if ($case === 'draft') {
                DB::table('payroll_periods')->where('id', $record->payroll_period_id)->update(['status' => 'approved']);
            } elseif ($case === 'generation') {
                DB::table('payroll_periods')->where('id', $record->payroll_period_id)->update(['generation' => 2]);
            } else {
                $employee->forceFill(['status' => 'inactive'])->save();
            }
            app(PayrollEmployeeDelivery::class)->send($id);
            $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'skipped', 'attempts' => 0]);
            DB::table('payroll_deliveries')->where('id', $id)->delete();
        }
        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }

    public function test_log_transport_and_pause_never_claim_delivery(): void
    {
        [$employee, $record, $id] = $this->fixture();
        config(['mail.default' => 'log']);
        app(PayrollEmployeeDelivery::class)->send($id);
        $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'pending', 'attempts' => 0]);
        config(['mail.default' => 'array']);
        DB::table('payroll_settings')->where('id', 1)->update(['rules' => json_encode(['employee_reports_enabled' => false])]);
        app(PayrollEmployeeDelivery::class)->send($id);
        $this->assertCount(0, Mail::getSymfonyTransport()->messages());
    }

    public function test_uncertain_delivery_is_not_automatically_resent_and_error_is_sanitized(): void
    {
        [$employee, $record, $id] = $this->fixture();
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Private provider token must not be recorded'));
        app(PayrollEmployeeDelivery::class)->send($id);
        app(PayrollEmployeeDelivery::class)->send($id);
        $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'uncertain', 'attempts' => 1]);
        $this->assertStringNotContainsString('Private provider token', DB::table('payroll_deliveries')->where('id', $id)->value('error'));
    }

    public function test_scheduler_recovers_pending_but_never_replays_accepted_or_uncertain_deliveries(): void
    {
        [$employee, $record, $id] = $this->fixture();
        Queue::fake([SendPayrollEmployeeReport::class]);
        DB::table('payroll_deliveries')->where('id', $id)->update(['updated_at' => now()->subMinutes(6)]);
        $this->artisan('payroll:deliver-reports')->assertSuccessful();
        Queue::assertPushed(SendPayrollEmployeeReport::class);
        Queue::fake([SendPayrollEmployeeReport::class]);
        DB::table('payroll_deliveries')->where('id', $id)->update(['status' => 'sending', 'updated_at' => now()->subMinutes(11)]);
        $this->artisan('payroll:deliver-reports')->assertSuccessful();
        $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'uncertain']);
        Queue::assertNothingPushed();
    }

    public function test_worker_uses_admin_sender_and_respects_live_pause_without_a_restart(): void
    {
        [$employee, $record, $id] = $this->fixture();
        $admin = User::factory()->create(['role' => 'admin']);
        $values = ['provider' => 'gmail', 'username' => 'sender@example.test', 'smtp_password' => 'private-password', 'from_address' => 'sender@example.test', 'from_name' => 'Payroll Team', 'enabled' => 0];
        $this->actingAs($admin)->post('/payroll/email-settings', $values)->assertSessionHasNoErrors();
        $service = app(PayrollEmployeeDelivery::class);
        $service->send($id);
        $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'pending', 'attempts' => 0]);
        $this->post('/payroll/email-settings', array_replace($values, ['enabled' => 1, 'smtp_password' => '']))->assertSessionHasNoErrors();
        $mailer = Mail::mailer('array');
        $settings = \Mockery::mock(PayrollMailSettings::class)->makePartial();
        $settings->shouldReceive('mailer')->once()->andReturn($mailer);
        $this->app->instance(PayrollMailSettings::class, $settings);
        $service->send($id);
        $mail = $mailer->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('sender@example.test', $mail->getFrom()[0]->getAddress());
        $this->assertSame($employee->email, $mail->getTo()[0]->getAddress());
        $this->assertCount(2, $mail->getAttachments());
        $this->assertDatabaseHas('payroll_deliveries', ['id' => $id, 'status' => 'accepted']);
    }
}
