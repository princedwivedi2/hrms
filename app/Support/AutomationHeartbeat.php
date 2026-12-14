<?php

namespace App\Support;

use App\Jobs\RecordAutomationHeartbeat;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutomationHeartbeat
{
    /** @return list<string> */
    public function queues(): array
    {
        $connection = config('queue.default');

        return array_values(array_unique([(string) config('queue.connections.'.$connection.'.queue', 'default'), 'attendance', 'leave', 'payroll', 'recruitment', 'performance', 'documents']));
    }

    public function asynchronous(): bool
    {
        return in_array(config('queue.connections.'.config('queue.default').'.driver'), ['database', 'redis', 'sqs', 'beanstalkd'], true);
    }

    public function tick(): void
    {
        DB::table('automation_heartbeats')->updateOrInsert(['component' => 'scheduler'], ['seen_at' => now(), 'updated_at' => now()]);
        if (! $this->asynchronous()) {
            return;
        }
        foreach ($this->queues() as $queue) {
            $component = 'worker:'.$queue;
            $token = DB::transaction(function () use ($component): ?string {
                DB::table('automation_heartbeats')->insertOrIgnore(['component' => $component, 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('automation_heartbeats')->where('component', $component)->lockForUpdate()->first();
                if ($row->pending) {
                    return null;
                }
                $token = (string) Str::uuid();
                DB::table('automation_heartbeats')->where('component', $component)->update(['token' => $token, 'pending' => true, 'requested_at' => now(), 'error' => null, 'updated_at' => now()]);

                return $token;
            }, 3);
            if ($token === null) {
                continue;
            }
            try {
                RecordAutomationHeartbeat::dispatch($queue, $token)->onConnection(config('queue.default'))->onQueue($queue)->afterCommit();
            } catch (\Throwable) {
                $this->failed($queue, $token);
            }
        }
    }

    public function acknowledge(string $queue, string $token): void
    {
        DB::table('automation_heartbeats')->where('component', 'worker:'.$queue)->where('token', $token)->where('pending', true)->update(['seen_at' => now(), 'pending' => false, 'error' => null, 'updated_at' => now()]);
    }

    public function failed(string $queue, string $token): void
    {
        DB::table('automation_heartbeats')->where('component', 'worker:'.$queue)->where('token', $token)->where('pending', true)->update(['pending' => false, 'error' => 'The background processing check could not complete. Review the processing service.', 'updated_at' => now()]);
    }

    /** @return array{scheduler: array, workers: array, modules: array} */
    public function overview(User $actor): array
    {
        abort_unless($actor->canAccessHrms() && app(AnalyticsReports::class)->hr($actor), 403);
        $rows = DB::table('automation_heartbeats')->get()->keyBy('component');
        $scheduler = $rows->get('scheduler');
        $schedulerState = ! $scheduler?->seen_at ? 'unknown' : (CarbonImmutable::parse($scheduler->seen_at)->lt(now()->subMinutes(3)) ? 'stale' : 'recent');
        $workers = [];
        foreach ($this->queues() as $queue) {
            $row = $rows->get('worker:'.$queue);
            $state = 'unknown';
            if (! $this->asynchronous()) {
                $state = 'not verified';
            } elseif ($row?->error) {
                $state = 'needs attention';
            } elseif ($row?->pending && CarbonImmutable::parse($row->requested_at)->lt(now()->subMinutes(5))) {
                $state = 'delayed';
            } elseif ($row?->seen_at) {
                $state = CarbonImmutable::parse($row->seen_at)->lt(now()->subMinutes(5)) ? 'stale' : 'recent';
            } elseif ($row?->pending) {
                $state = 'waiting';
            }
            $workers[] = ['queue' => $queue, 'state' => $state, 'seen_at' => $row?->seen_at];
        }

        return ['scheduler' => ['state' => $schedulerState, 'seen_at' => $scheduler?->seen_at], 'workers' => $workers, 'modules' => app(AutomationHealth::class)->overview($actor)];
    }
}
