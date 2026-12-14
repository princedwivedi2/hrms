<?php

namespace App\Console\Commands;

use App\Support\AutomationHeartbeat;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hrms:heartbeat')]
#[Description('Record an automation check and send bounded probes to the configured background queues')]
class CheckAutomationHeartbeat extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AutomationHeartbeat $heartbeat): int
    {
        $heartbeat->tick();
        $this->info('Automation check recorded. Background queue checks are pending until workers acknowledge them.');

        return self::SUCCESS;
    }
}
