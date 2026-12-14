<?php

namespace App\Jobs;

use App\Support\PayrollEmployeeDelivery;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendPayrollEmployeeReport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public int $uniqueFor = 300;

    public function __construct(public int $deliveryId)
    {
        $this->onQueue('payroll');
    }

    public function uniqueId(): string
    {
        return (string) $this->deliveryId;
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(PayrollEmployeeDelivery $delivery): void
    {
        $delivery->send($this->deliveryId);
    }

    public function failed(?\Throwable $exception): void
    {
        DB::table('payroll_deliveries')->where('id', $this->deliveryId)->whereIn('status', ['pending', 'sending'])->update(['status' => 'uncertain', 'error' => 'Worker stopped before completion. Verify delivery and PDF storage before retrying.', 'updated_at' => now()]);
    }
}
