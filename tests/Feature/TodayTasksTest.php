<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\CompanyPolicies;
use App\Support\TodayTasks;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TodayTasksTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function tasks(User $actor): Collection
    {
        return collect(app(TodayTasks::class)->for($actor))->keyBy('key');
    }

    public function test_personal_tasks_are_scoped_and_resolved_records_disappear_without_a_second_completion_step(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $record = AttendanceRecord::create(['user_id' => $employee->id, 'work_date' => today()->subDay()]);
        $record->forceFill(['status' => 'missing_punch'])->save();
        $outside = AttendanceRecord::create(['user_id' => $other->id, 'work_date' => today()->subDay()]);
        $outside->forceFill(['status' => 'missing_punch'])->save();
        EmployeeDocument::factory()->create(['user_id' => $employee->id, 'visibility' => 'hr', 'expires_on' => today()->subDay()]);
        $doc = EmployeeDocument::factory()->create(['user_id' => $employee->id, 'visibility' => 'employee', 'expires_on' => today()->addDays(3)]);
        $tasks = $this->tasks($employee);
        $this->assertSame(1, $tasks['my-attendance']['count']);
        $this->assertSame(1, $tasks['my-renewals']['count']);
        $this->assertFalse($tasks->has('document-reviews'));
        $this->assertFalse($tasks->has('payroll-email-setup'));
        $this->actingAs($employee)->get('/dashboard')->assertOk()->assertSee('My tasks today')->assertDontSee('Automation status &amp; setup', false);
        $record->forceFill(['status' => 'present'])->save();
        $doc->forceFill(['superseded_at' => now()])->save();
        $this->assertFalse($this->tasks($employee)->has('my-attendance'));
        $this->assertFalse($this->tasks($employee)->has('my-renewals'));
        $this->assertDatabaseCount('attendance_notices', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_waiting_corrections_are_not_repeated_as_new_employee_actions(): void
    {
        $employee = User::factory()->create();
        $record = AttendanceRecord::create(['user_id' => $employee->id, 'work_date' => today()->subDay()]);
        $record->forceFill(['status' => 'missing_punch'])->save();
        DB::table('attendance_requests')->insert(['user_id' => $employee->id, 'work_date' => $record->work_date->toDateString(), 'kind' => 'correction', 'status' => 'pending', 'payload' => '{}', 'reason' => 'Checkout correction', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertFalse($this->tasks($employee)->has('my-attendance'));
        $this->assertDatabaseCount('attendance_requests', 1);
    }

    public function test_rm_gets_only_reviewable_direct_team_tasks_and_loses_them_after_role_change(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $member = User::factory()->create(['manager_id' => $manager->id]);
        $outside = User::factory()->create();
        foreach ([$manager, $member, $outside] as $person) {
            DB::table('attendance_requests')->insert(['user_id' => $person->id, 'work_date' => today()->toDateString(), 'kind' => 'correction', 'status' => 'pending', 'payload' => '{}', 'reason' => 'Attendance correction', 'created_at' => now(), 'updated_at' => now()]);
        }
        $leave = LeaveRequest::create(['user_id' => $member->id, 'type' => 'annual', 'starts_on' => today(), 'ends_on' => today(), 'reason' => 'Requested leave']);
        DB::table('leave_approvals')->insert(['leave_request_id' => $leave->id, 'revision' => $leave->fresh()->revision, 'step' => 1, 'role' => 'manager', 'approver_id' => $manager->id, 'status' => 'pending', 'opened_at' => now()]);
        $tasks = $this->tasks($manager);
        $this->assertSame(1, $tasks['attendance-approvals']['count']);
        $this->assertSame(1, $tasks['leave-approvals']['count']);
        DB::table('leave_approvals')->where('leave_request_id', $leave->id)->update(['status' => 'approved']);
        $this->assertFalse($this->tasks($manager)->has('leave-approvals'));
        $manager->forceFill(['role' => 'employee'])->save();
        $this->assertFalse($this->tasks($manager->fresh())->has('attendance-approvals'));
    }

    public function test_policy_tasks_follow_publication_acknowledgement_and_real_deadlines(): void
    {
        $employee = User::factory()->create();
        $author = User::factory()->create(['role' => 'admin']);
        $reviewer = User::factory()->create(['role' => 'hr']);
        $policies = app(CompanyPolicies::class);
        $id = $policies->create($author, ['title' => 'Workplace policy', 'category' => 'Internal', 'body' => 'Approved workplace guidance for employees to acknowledge.', 'change_summary' => 'Initial reviewed version', 'effective_on' => today()->toDateString(), 'review_on' => today()->addYear()->toDateString(), 'ack_required' => true, 'ack_days' => 7, 'reminder_days' => 2, 'escalation_days' => 7]);
        $this->assertFalse($this->tasks($employee)->has('my-policies'));
        $policies->transition($author, $id, 'submit', 'Ready for independent review');
        $policies->transition($reviewer, $id, 'approve', 'Reviewed complete guidance');
        $policies->publish($id, $reviewer);
        $this->assertSame(1, $this->tasks($employee)['my-policies']['count']);
        $due = DB::table('policy_acknowledgements')->where('user_id', $employee->id)->value('due_on');
        $this->assertSame($due, $this->tasks($employee)['my-policies']['deadline']);
        $policies->acknowledge($employee, $id, true);
        $this->assertFalse($this->tasks($employee)->has('my-policies'));
    }

    public function test_hr_review_counts_exclude_self_uploaded_independent_documents_and_dashboard_reads_do_not_create_work(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);
        $employee = User::factory()->create();
        DB::table('document_categories')->where('code', 'other')->update(['independent_review' => true]);
        EmployeeDocument::factory()->create(['user_id' => $employee->id, 'uploaded_by' => $hr->id]);
        $reviewable = EmployeeDocument::factory()->create(['user_id' => $employee->id, 'uploaded_by' => $employee->id]);
        $this->assertSame(1, $this->tasks($hr)['document-reviews']['count']);
        $this->actingAs($hr)->get('/dashboard')->assertOk()->assertSee('Automation status')->assertDontSee('Set up payroll email');
        $reviewable->forceFill(['status' => 'verified'])->save();
        $this->assertFalse($this->tasks($hr)->has('document-reviews'));
        $this->assertDatabaseCount('automation_heartbeats', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_task_queries_stay_bounded_when_the_number_of_records_grows(): void
    {
        $employee = User::factory()->create();
        EmployeeDocument::factory()->count(100)->create(['user_id' => $employee->id, 'uploaded_by' => $employee->id, 'visibility' => 'employee', 'expires_on' => today()->addDay()]);
        DB::enableQueryLog();
        try {
            $tasks = $this->tasks($employee);
            $queries = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertSame(100, $tasks['my-renewals']['count']);
        $this->assertLessThanOrEqual(14, $queries);
    }

    public function test_disabled_accounts_cannot_read_task_data(): void
    {
        $actor = User::factory()->create(['status' => 'archived']);
        $this->expectException(HttpException::class);
        app(TodayTasks::class)->for($actor);
    }

    public function test_payroll_tasks_follow_the_current_role_step_and_preserve_independent_approval(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);
        $creator = User::factory()->create(['role' => 'admin']);
        $id = DB::table('payroll_periods')->insertGetId(['name' => 'Review period', 'frequency' => 'monthly', 'starts_on' => '2026-09-01', 'ends_on' => '2026-09-30', 'processing_on' => '2026-10-01', 'pay_on' => '2026-10-02', 'salary_month' => '2026-09', 'status' => 'under_review', 'rules' => '{}', 'generation' => 2, 'created_by' => $creator->id]);
        DB::table('payroll_approvals')->insert(['payroll_period_id' => $id, 'generation' => 2, 'step' => 1, 'role' => 'hr', 'status' => 'pending']);
        $this->assertSame(1, $this->tasks($hr)['payroll-approvals']['count']);
        $this->assertFalse($this->tasks($creator)->has('payroll-approvals'));
        DB::table('payroll_periods')->where('id', $id)->update(['created_by' => $hr->id]);
        $this->assertFalse($this->tasks($hr)->has('payroll-approvals'));
        DB::table('payroll_periods')->where('id', $id)->update(['status' => 'approved']);
        $finance = User::factory()->create(['role' => 'finance']);
        $this->assertSame(1, $this->tasks($finance)['payroll-finalization']['count']);
        $this->assertFalse($this->tasks($hr)->has('payroll-finalization'));
        DB::table('payroll_periods')->where('id', $id)->update(['status' => 'finalized']);
        $this->assertFalse($this->tasks($finance)->has('payroll-finalization'));
    }
}
