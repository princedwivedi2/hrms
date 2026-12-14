<?php

namespace App\Console\Commands;

use App\Jobs\SendPayrollEmployeeReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('payroll:deliver-reports')]
#[Description('Dispatch pending individual payroll reports and flag interrupted deliveries')]
class DeliverPayrollReports extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        DB::table('payroll_deliveries')->where('status', 'sending')->where('updated_at', '<=', now()->subMinutes(10))->update(['status' => 'uncertain', 'error' => 'Worker acknowledgement missing. Verify provider records before resending.', 'updated_at' => now()]);
        DB::table('payroll_deliveries')->where('status', 'pending')->where('attempts', '<', 3)->where('updated_at', '<=', now()->subMinutes(5))->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                SendPayrollEmployeeReport::dispatch($row->id)->afterCommit();
            }
        });
        $this->info('Pending employee reports queued; uncertain deliveries require review.');

        return self::SUCCESS;
    }
}
