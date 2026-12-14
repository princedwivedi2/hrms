<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\AttendanceEngine;
use App\Support\HrNavigation;
use App\Support\LeaveWorkflow;
use App\Support\PerformanceWorkflow;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RoleWorkspaceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_uses_the_stored_role_and_never_promotes_the_role_posted_by_the_browser(): void
    {
        foreach (['employee', 'manager', 'hr'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->withSession(['url.intended' => '/payroll/settings'])->post('/login', ['email' => $user->email, 'password' => 'password', 'role' => 'admin'])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->assertSame($role, $user->fresh()->role);
            $this->get('/dashboard')->assertOk()->assertSee($user->roleLabel());
            $this->post('/logout');
        }
    }

    public function test_employee_menu_hides_administration_and_direct_admin_requests_are_denied(): void
    {
        $employee = User::factory()->create();
        $labels = array_column(HrNavigation::items($employee), 'label');
        $this->assertContains('My profile', $labels);
        $this->assertContains('My payslips', $labels);
        foreach (['Employees', 'My team', 'Recruitment', 'People operations', 'Analytics & reports', 'Organization', 'Onboarding', 'My interviews'] as $extra) {
            $this->assertNotContains($extra, $labels);
        }
        $this->actingAs($employee);
        foreach (['/employees', '/employees/create', '/my-team', '/payroll/settings', '/attendance/settings', '/recruitment/settings', '/operations', '/analytics', '/analytics/reports'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->get('/people/'.$employee->id)->assertOk();
        $this->get('/payroll')->assertOk();
    }

    public function test_rm_team_and_dashboard_only_include_direct_reports(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $member = User::factory()->create(['manager_id' => $manager->id, 'name' => 'Assigned Team Person', 'personal_email' => 'private-team@example.test']);
        $outsider = User::factory()->create(['name' => 'Unrelated Workforce Person']);
        foreach ([$member, $outsider] as $person) {
            AttendanceRecord::create(['user_id' => $person->id, 'work_date' => today(), 'clocked_in_at' => now()]);
        }
        $labels = array_column(HrNavigation::items($manager), 'label');
        $this->assertContains('My team', $labels);
        $this->assertNotContains('Employees', $labels);
        $this->assertNotContains('Recruitment', $labels);
        $this->actingAs($manager)->get('/my-team')->assertOk()->assertSee($member->name)->assertDontSee($outsider->name)->assertDontSee('private-team@example.test');
        $this->get('/dashboard')->assertOk()->assertViewHas('isManager', true)->assertViewHas('metrics', fn (array $metrics) => $metrics['present'] === 1 && $metrics['employees'] === 1);
        $this->get('/employees')->assertForbidden();
        $this->get('/payroll/settings')->assertForbidden();
        $this->get('/attendance?employee='.$outsider->id)->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 0);
    }

    public function test_hr_can_manage_employees_but_cannot_edit_privileged_accounts_or_system_settings(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);
        $employee = User::factory()->create(['employee_code' => 'ROLE-101']);
        $this->actingAs($hr)->get('/employees')->assertOk();
        $this->get('/employees/'.$employee->id.'/edit')->assertOk();
        $this->put('/employees/'.$employee->id, ['name' => 'Updated employee', 'email' => $employee->email, 'employee_code' => $employee->employee_code, 'role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame('employee', $employee->fresh()->role);
        $this->assertSame('Updated employee', $employee->fresh()->name);
        $this->post('/employees', ['name' => 'New staff member', 'email' => 'newstaff@example.test', 'employee_code' => 'NEW123', 'password' => 'Long-password-2026', 'password_confirmation' => 'Long-password-2026', 'role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'newstaff@example.test', 'role' => 'employee']);
        foreach (['admin', 'finance', 'hr'] as $protectedRole) {
            $protected = User::factory()->create(['role' => $protectedRole]);
            $this->get('/employees/'.$protected->id.'/edit')->assertForbidden();
            $this->put('/employees/'.$protected->id, ['name' => 'Changed', 'email' => $protected->email, 'employee_code' => $protected->employee_code])->assertForbidden();
        }
        $this->get('/payroll/settings')->assertForbidden();
        $this->get('/employees/options')->assertForbidden();
        $this->post('/employees/'.$employee->id.'/role', ['role' => 'hr', 'reason' => 'Not authorized'])->assertForbidden();
    }

    public function test_admin_assigns_roles_with_audit_history_and_others_cannot_escalate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create();
        $this->actingAs($admin)->get('/people/'.$employee->id.'?tab=employment')->assertOk()->assertSee('Login access role');
        $this->post('/employees/'.$employee->id.'/role', ['role' => 'manager', 'reason' => 'Assigned reporting manager'])->assertSessionHasNoErrors();
        $this->assertSame('manager', $employee->fresh()->role);
        $this->assertDatabaseHas('employee_activities', ['user_id' => $employee->id, 'actor_id' => $admin->id, 'event' => 'role_changed']);
        $this->post('/employees/'.$employee->id.'/role', ['role' => 'admin', 'reason' => 'Unapproved promotion'])->assertSessionHasErrors('role');
        $this->post('/employees/'.$admin->id.'/role', ['role' => 'employee', 'reason' => 'Change own role'])->assertForbidden();
        $this->actingAs($employee->fresh())->post('/employees/'.$employee->id.'/role', ['role' => 'hr', 'reason' => 'Self promotion attempt'])->assertForbidden();
        $this->get('/people/'.$employee->id.'?tab=employment')->assertDontSee('Login access role');
    }

    public function test_unrecognized_role_cannot_sign_in(): void
    {
        $user = User::factory()->create(['role' => 'unknown']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_changing_rm_to_employee_revokes_team_scope_even_when_reporting_links_remain(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $member = User::factory()->create(['manager_id' => $manager->id]);
        $record = AttendanceRecord::create(['user_id' => $member->id, 'work_date' => today(), 'clocked_in_at' => now()]);
        $leave = LeaveRequest::create(['user_id' => $member->id, 'type' => 'annual', 'starts_on' => today(), 'ends_on' => today(), 'reason' => 'Private team request']);
        $this->actingAs($manager)->get('/attendance/history/'.$record->id)->assertOk();
        $manager->role = 'employee';
        $manager->save();
        $this->actingAs($manager->fresh())->get('/my-team')->assertForbidden();
        $this->get('/attendance/history/'.$record->id)->assertNotFound();
        $this->get('/leave/'.$leave->id)->assertNotFound();
        $this->get('/leave')->assertOk()->assertDontSee('Private team request');
        $this->assertFalse(app(AttendanceEngine::class)->canReview($manager->fresh(), $member));
        $this->assertFalse(app(LeaveWorkflow::class)->canReview($manager->fresh(), $leave));
        $this->assertFalse(app(PerformanceWorkflow::class)->employees($manager->fresh())->where('id', $member->id)->exists());
    }
}
