<?php

namespace Tests\Feature;

use App\Models\HrRecord;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HrOperationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employee_can_clock_in_and_out_once_per_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/attendance/clock-in')->assertRedirect();
        $this->actingAs($user)->post('/attendance/clock-in')->assertRedirect();
        $this->assertDatabaseCount('attendance_records', 1);
        $this->actingAs($user)->post('/attendance/clock-out')->assertRedirect();
        $this->assertDatabaseMissing('attendance_records', ['user_id' => $user->id, 'clocked_out_at' => null]);
    }

    public function test_employee_can_request_leave_but_cannot_approve_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/leave', ['type' => 'annual', 'starts_on' => today()->addDay()->toDateString(), 'ends_on' => today()->addDays(2)->toDateString(), 'reason' => 'Family time'])->assertRedirect();
        $leave = LeaveRequest::firstOrFail();
        $this->actingAs($user)->post('/leave/'.$leave->id.'/review', ['status' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_admin_can_approve_leave_and_manage_operations_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create();
        $leave = LeaveRequest::create(['user_id' => $employee->id, 'type' => 'sick', 'starts_on' => today()->addDay(), 'ends_on' => today()->addDay(), 'reason' => 'Recovery']);
        $this->actingAs($admin)->post('/leave/'.$leave->id.'/review', ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $leave->fresh()->status);
        $this->actingAs($admin)->post('/records', ['module' => 'assets', 'user_id' => $employee->id, 'title' => 'Laptop assignment', 'status' => 'open'])->assertRedirect('/operations');
        $this->assertDatabaseHas('hr_records', ['module' => 'assets', 'user_id' => $employee->id]);
    }

    public function test_employee_only_sees_their_operations_records(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        HrRecord::create(['module' => 'payroll', 'user_id' => $employee->id, 'title' => 'September payroll', 'status' => 'completed', 'created_by' => $admin->id]);
        HrRecord::create(['module' => 'payroll', 'user_id' => $other->id, 'title' => 'Private other payroll', 'status' => 'completed', 'created_by' => $admin->id]);
        $this->actingAs($employee)->get('/operations')->assertOk()->assertSee('September payroll')->assertDontSee('Private other payroll');
    }
}
