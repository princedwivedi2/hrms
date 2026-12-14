<?php

namespace App\Jobs;

use App\Support\AutomationHeartbeat;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordAutomationHeartbeat implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 10;

    public function __construct(public string $queueName, public string $token) {}

    /**
     * Execute the job.
     */
    public function handle(AutomationHeartbeat $heartbeat): void
    {
        $heartbeat->acknowledge($this->queueName, $this->token);
    }

    public function backoff(): array
    {
        return [5, 15, 30];
    }

    public function failed(?\Throwable $exception): void
    {
        app(AutomationHeartbeat::class)->failed($this->queueName, $this->token);
    }
}
