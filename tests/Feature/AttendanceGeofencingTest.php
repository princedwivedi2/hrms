<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceGeofencingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function employee(): User
    {
        $branch = Branch::factory()->create();
        $branch->forceFill(['latitude' => 28.6, 'longitude' => 77.2, 'radius_meters' => 200, 'geofence_enabled' => true])->save();

        return User::factory()->create(['branch_id' => $branch->id]);
    }

    private function coordinates(array $overrides = []): array
    {
        return array_replace(['latitude' => 28.6, 'longitude' => 77.2, 'accuracy' => 10, 'captured_at' => now()->timestamp], $overrides);
    }

    public function test_inside_punch_stores_location_and_replay_preserves_original_evidence(): void
    {
        $employee = $this->employee();
        $key = 'e3bac5ba-e7dc-4a83-9436-abf6f8cbff9e';
        $this->actingAs($employee)->post('/attendance/clock-in', $this->coordinates(['event_key' => $key]))->assertSessionHasNoErrors();
        $event = DB::table('attendance_events')->first();
        $location = json_decode($event->location, true);
        $this->assertSame('office', $location['mode']);
        $this->assertEquals(28.6, $location['latitude']);
        $this->assertSame($employee->branch_id, $location['branch_id']);
        $this->get('/attendance/history/'.$event->attendance_record_id)->assertOk()->assertSee('28.6')->assertSee('Office');
        $this->travel(2)->minutes();
        $this->post('/attendance/clock-in', ['event_key' => $key])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendance_events', 1);
        $this->assertSame($event->location, DB::table('attendance_events')->value('location'));
    }

    public function test_missing_stale_invalid_inaccurate_and_outside_locations_do_not_create_punches(): void
    {
        $this->actingAs($this->employee());
        foreach ([[], $this->coordinates(['captured_at' => now()->subMinutes(3)->timestamp]), $this->coordinates(['latitude' => 91]), $this->coordinates(['accuracy' => 101]), $this->coordinates(['latitude' => 28.7]), $this->coordinates(['captured_at' => now()->addMinutes(2)->timestamp])] as $data) {
            $this->post('/attendance/clock-in', $data)->assertSessionHasErrors();
            $this->assertDatabaseCount('attendance_events', 0);
        }
    }

    public function test_clock_out_and_breaks_enforce_the_boundary(): void
    {
        $this->actingAs($this->employee());
        $this->post('/attendance/clock-out', $this->coordinates(['latitude' => 29]))->assertSessionHasErrors('location');
        $this->post('/attendance/break', $this->coordinates(['kind' => 'break_start', 'latitude' => 29]))->assertSessionHasErrors('location');
        $this->assertDatabaseCount('attendance_events', 0);
    }

    public function test_admin_can_grant_remote_capture_and_revoke_it_with_an_audit_trail(): void
    {
        $employee = $this->employee();
        $admin = User::factory()->create(['role' => 'admin']);
        $permission = ['kind' => 'remote', 'user_id' => $employee->id, 'remote_attendance_allowed' => 1, 'reason' => 'Approved home working'];
        $this->actingAs($admin)->post('/attendance/settings', $permission)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_audits', ['action' => 'remote_access_saved', 'actor_id' => $admin->id]);
        $this->actingAs($employee->fresh())->post('/attendance/clock-in', $this->coordinates(['latitude' => 29]))->assertSessionHasNoErrors();
        $this->assertSame('remote', json_decode(DB::table('attendance_events')->value('location'), true)['mode']);
        $this->post('/attendance/clock-out', [])->assertSessionHasErrors('latitude');
        $this->actingAs($admin)->post('/attendance/settings', array_replace($permission, ['remote_attendance_allowed' => 0]))->assertSessionHasNoErrors();
        $this->actingAs($employee->fresh())->post('/attendance/clock-out', $this->coordinates(['latitude' => 29]))->assertSessionHasErrors('location');
        $this->assertDatabaseCount('attendance_events', 1);
    }

    public function test_only_admin_can_set_office_or_remote_permission_and_location_inputs_are_validated(): void
    {
        $employee = $this->employee();
        $location = ['kind' => 'location', 'branch_id' => $employee->branch_id, 'latitude' => 28.6, 'longitude' => 77.2, 'radius_meters' => 200, 'geofence_enabled' => 1, 'reason' => 'Office location verified'];
        foreach (['employee', 'manager', 'hr'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->post('/attendance/settings', $location)->assertForbidden();
            $this->post('/attendance/settings', ['kind' => 'remote', 'user_id' => $employee->id, 'remote_attendance_allowed' => 1, 'reason' => 'Unapproved home working'])->assertForbidden();
        }
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/attendance/settings', array_replace($location, ['latitude' => 95, 'radius_meters' => 0]))->assertSessionHasErrors(['latitude', 'radius_meters']);
        $this->post('/attendance/settings', $location)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_audits', ['action' => 'location_access_saved', 'actor_id' => $admin->id]);
        $this->get('/attendance/settings')->assertOk()->assertSee('Allow remote attendance')->assertSee('Use my location');
    }

    public function test_unconfigured_office_captures_location_without_a_boundary_and_employees_cannot_self_exempt(): void
    {
        $employee = User::factory()->create();
        $this->actingAs($employee)->post('/attendance/clock-in', $this->coordinates())->assertSessionHasNoErrors();
        $this->assertSame('capture_only', json_decode(DB::table('attendance_events')->value('location'), true)['mode']);
        $other = $this->employee();
        $this->actingAs($other)->post('/attendance/clock-in', $this->coordinates(['latitude' => 29, 'remote_attendance_allowed' => 1]))->assertSessionHasErrors('location');
    }
}
