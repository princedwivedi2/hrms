<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HrFoundationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active']);
    }

    private function payload(): array
    {
        return ['name' => 'Test Colleague', 'email' => 'colleague@example.test', 'employee_code' => 'EMP-001', 'password' => 'Private-pass-2026', 'password_confirmation' => 'Private-pass-2026'];
    }

    public function test_guests_cannot_access_directory(): void
    {
        $this->get('/employees')->assertRedirect('/login');
    }

    public function test_valid_login_authenticates_user(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_does_not_authenticate(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_archived_user_cannot_login(): void
    {
        $user = User::factory()->create(['status' => 'archived']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_archived_session_is_signed_out(): void
    {
        $user = User::factory()->create(['status' => 'archived']);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'throttle@example.test', 'password' => 'incorrect']);
        }
        $this->post('/login', ['email' => 'throttle@example.test', 'password' => 'incorrect'])->assertTooManyRequests();
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_employee_cannot_access_hr_routes(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();
        $department = Department::factory()->create();
        $this->actingAs($user);
        $this->get('/employees')->assertForbidden();
        $this->get('/employees/create')->assertForbidden();
        $this->get('/employees/'.$target->id.'/edit')->assertForbidden();
        $this->post('/employees', $this->payload())->assertForbidden();
        $this->put('/employees/'.$target->id, $this->payload())->assertForbidden();
        $this->post('/employees/'.$target->id.'/archive')->assertForbidden();
        $this->post('/employees/'.$target->id.'/restore')->assertForbidden();
        $this->get('/departments')->assertForbidden();
        $this->post('/departments', ['name' => 'Forbidden'])->assertForbidden();
        $this->put('/departments/'.$department->id, ['name' => 'Forbidden'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['employee_code' => 'EMP-001']);
        $this->assertDatabaseMissing('departments', ['name' => 'Forbidden']);
    }

    public function test_employee_dashboard_does_not_expose_other_people(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['email' => 'private-other@example.test']);
        $this->actingAs($user)->get('/dashboard')->assertSee('My employment')->assertDontSee($other->email);
    }

    public function test_admin_creates_employee_and_cannot_inject_admin_role(): void
    {
        $admin = $this->admin();
        $department = Department::factory()->create();
        $this->actingAs($admin)->post('/employees', $this->payload() + ['department_id' => $department->id, 'role' => 'admin', 'status' => 'archived'])->assertRedirect('/employees');
        $user = User::where('employee_code', 'EMP-001')->firstOrFail();
        $this->assertSame('employee', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertTrue(Hash::check('Private-pass-2026', $user->password));
    }

    public function test_duplicate_employee_email_and_code_are_rejected(): void
    {
        $existing = User::factory()->create(['employee_code' => 'EMP-001']);
        $payload = $this->payload();
        $payload['email'] = $existing->email;
        $this->actingAs($this->admin())->post('/employees', $payload)->assertSessionHasErrors(['email', 'employee_code']);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_invalid_employee_fields_are_rejected(): void
    {
        $this->actingAs($this->admin())->post('/employees', ['name' => '', 'email' => 'invalid', 'employee_code' => '', 'department_id' => 999, 'joined_on' => 'yesterday', 'password' => 'short', 'password_confirmation' => 'different'])->assertSessionHasErrors(['name', 'email', 'employee_code', 'department_id', 'joined_on', 'password']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_edit_keeps_password_if_left_blank(): void
    {
        $user = User::factory()->create(['employee_code' => 'EMP-002']);
        $oldHash = $user->password;
        $this->actingAs($this->admin())->put('/employees/'.$user->id, ['name' => 'Changed Name', 'email' => $user->email, 'employee_code' => 'EMP-002', 'password' => ''])->assertRedirect('/employees');
        $this->assertSame('Changed Name', $user->fresh()->name);
        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_archive_and_restore_preserve_employee_record(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin());
        $this->post('/employees/'.$user->id.'/archive')->assertRedirect();
        $this->assertSame('archived', $user->fresh()->status);
        $this->post('/employees/'.$user->id.'/restore')->assertRedirect();
        $this->assertSame('active', $user->fresh()->status);
    }

    public function test_admin_cannot_be_archived(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/employees/'.$admin->id.'/archive')->assertUnprocessable();
        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_directory_search_and_output_escaping(): void
    {
        User::factory()->create(['name' => '<script>alert(1)</script>', 'employee_code' => 'FIND-ME']);
        User::factory()->create(['email' => 'unrelated@example.test']);
        $this->actingAs($this->admin())->get('/employees?q=FIND-ME')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('unrelated@example.test');
    }

    public function test_admin_screens_render(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->admin());
        foreach (['/dashboard', '/employees/create', '/employees/'.$user->id.'/edit', '/departments', '/password'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_department_create_and_rename(): void
    {
        $this->actingAs($this->admin())->post('/departments', ['name' => 'Engineering'])->assertRedirect();
        $department = Department::where('name', 'Engineering')->firstOrFail();
        $this->put('/departments/'.$department->id, ['name' => 'Product Engineering'])->assertRedirect();
        $this->assertSame('Product Engineering', $department->fresh()->name);
    }

    public function test_duplicate_department_is_rejected(): void
    {
        Department::factory()->create(['name' => 'People']);
        $this->actingAs($this->admin())->post('/departments', ['name' => 'People'])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('departments', 1);
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/password', ['current_password' => 'incorrect', 'password' => 'New-private-pass-2026', 'password_confirmation' => 'New-private-pass-2026'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_change_updates_hash(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/password', ['current_password' => 'password', 'password' => 'New-private-pass-2026', 'password_confirmation' => 'New-private-pass-2026'])->assertRedirect();
        $this->assertTrue(Hash::check('New-private-pass-2026', $user->fresh()->password));
    }

    public function test_admin_command_creates_administrator(): void
    {
        $this->artisan('hrms:create-admin', ['email' => 'admin@example.test'])->expectsQuestion('Choose a password (at least 12 characters)', 'Private-admin-2026')->expectsOutput('Administrator created.')->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'role' => 'admin', 'status' => 'active']);
    }
}
