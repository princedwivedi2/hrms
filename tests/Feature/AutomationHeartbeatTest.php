<?php

namespace Tests\Feature;

use App\Jobs\RecordAutomationHeartbeat;
use App\Models\User;
use App\Support\AutomationHeartbeat;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AutomationHeartbeatTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function monitor(): AutomationHeartbeat
    {
        config(['queue.default' => 'database']);
        Queue::fake([RecordAutomationHeartbeat::class]);

        return app(AutomationHeartbeat::class);
    }

    public function test_checks_are_scheduled_and_pending_probes_do_not_accumulate_when_workers_are_offline(): void
    {
        $monitor = $this->monitor();
        $this->artisan('hrms:heartbeat')->assertSuccessful();
        $monitor->tick();
        $this->travel(6)->minutes();
        $monitor->tick();
        Queue::assertPushed(RecordAutomationHeartbeat::class, count($monitor->queues()));
        $this->assertDatabaseCount('automation_heartbeats', count($monitor->queues()) + 1);
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertDatabaseCount('attendance_runs', 0);
        $this->assertDatabaseCount('attendance_notices', 0);
        $this->assertDatabaseCount('jobs', 0);
        $status = $monitor->overview(User::factory()->create(['role' => 'admin']));
        $this->assertSame('recent', $status['scheduler']['state']);
        foreach ($status['workers'] as $worker) {
            $this->assertSame('delayed', $worker['state']);
        }
        $scheduled = collect(Schedule::events())->first(fn ($event) => str_contains($event->command ?? '', 'hrms:heartbeat'));
        $this->assertNotNull($scheduled);
        $this->assertSame('* * * * *', $scheduled->expression);
    }

    public function test_only_the_current_probe_can_acknowledge_a_worker_and_workflow_success_is_separate(): void
    {
        $monitor = $this->monitor();
        $monitor->tick();
        $first = DB::table('automation_heartbeats')->where('component', 'worker:attendance')->first();
        (new RecordAutomationHeartbeat('attendance', $first->token))->handle($monitor);
        $actor = User::factory()->create(['role' => 'hr']);
        $status = $monitor->overview($actor);
        $attendance = collect($status['workers'])->firstWhere('queue', 'attendance');
        $this->assertSame('recent', $attendance['state']);
        $this->assertSame('unknown', $status['modules']['attendance']['state']);
        $this->travel(1)->minutes();
        $monitor->tick();
        $new = DB::table('automation_heartbeats')->where('component', 'worker:attendance')->first();
        $this->assertNotSame($first->token, $new->token);
        (new RecordAutomationHeartbeat('attendance', $first->token))->handle($monitor);
        $this->assertDatabaseHas('automation_heartbeats', ['component' => 'worker:attendance', 'token' => $new->token, 'pending' => true, 'seen_at' => $first->seen_at ?? $attendance['seen_at']]);
    }

    public function test_inline_connections_never_claim_background_workers_were_verified(): void
    {
        $monitor = $this->monitor();
        config(['queue.default' => 'sync']);
        $monitor->tick();
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('automation_heartbeats', 1);
        $status = $monitor->overview(User::factory()->create(['role' => 'admin']));
        foreach ($status['workers'] as $worker) {
            $this->assertSame('not verified', $worker['state']);
        }
    }

    public function test_stale_scheduler_is_visible_and_failed_probes_are_sanitized_and_can_be_rechecked(): void
    {
        $monitor = $this->monitor();
        $monitor->tick();
        $row = DB::table('automation_heartbeats')->where('component', 'worker:payroll')->first();
        (new RecordAutomationHeartbeat('payroll', $row->token))->failed(new \RuntimeException('private connection secret'));
        $status = $monitor->overview(User::factory()->create(['role' => 'hr']));
        $this->assertSame('needs attention', collect($status['workers'])->firstWhere('queue', 'payroll')['state']);
        $this->assertStringNotContainsString('private connection secret', DB::table('automation_heartbeats')->where('component', 'worker:payroll')->value('error'));
        $monitor->tick();
        Queue::assertPushed(RecordAutomationHeartbeat::class, count($monitor->queues()) + 1);
        $this->travel(4)->minutes();
        $this->assertSame('stale', $monitor->overview(User::factory()->create(['role' => 'admin']))['scheduler']['state']);
    }

    public function test_dashboard_does_not_treat_missing_evidence_as_healthy_and_does_not_dispatch_probes(): void
    {
        $monitor = $this->monitor();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->assertSame('unknown', $monitor->overview($admin)['scheduler']['state']);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Automation status')->assertSee('No recent scheduled check');
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('automation_heartbeats', 0);
    }

    public function test_employee_cannot_read_operational_diagnostics(): void
    {
        $this->expectException(HttpException::class);
        app(AutomationHeartbeat::class)->overview(User::factory()->create());
    }
}
