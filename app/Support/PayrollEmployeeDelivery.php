<?php

namespace App\Support;

use App\Jobs\SendPayrollEmployeeReport;
use App\Models\User;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

class PayrollEmployeeDelivery
{
    public function enqueue(object $record): void
    {
        DB::table('payroll_deliveries')->insertOrIgnore(['payroll_record_id' => $record->id, 'generation' => $record->generation, 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('payroll_deliveries')->where('payroll_record_id', $record->id)->where('generation', $record->generation)->value('id');
        SendPayrollEmployeeReport::dispatch($id)->afterCommit();
    }

    public function send(int $id): void
    {
        $delivery = DB::table('payroll_deliveries')->find($id);
        if (! $delivery || $delivery->status !== 'pending' || $delivery->attempts >= 3) {
            return;
        }
        if (! (app(PayrollPolicy::class)->settings()['employee_reports_enabled'] ?? true)) {
            return;
        }
        $record = DB::table('payroll_records')->find($delivery->payroll_record_id);
        $period = $record ? DB::table('payroll_periods')->find($record->payroll_period_id) : null;
        $employee = $record ? User::find($record->user_id) : null;
        if (! $record || ! $period || $period->status !== 'finalized' || ! $period->finalized_at || ! $record->finalized_at || $record->status !== 'finalized' || $record->generation !== $delivery->generation || $period->generation !== $delivery->generation) {
            $this->outcome($id, 'skipped', 'Payroll is not a finalized current-generation record.');

            return;
        }
        if (! $employee || ! $employee->canAccessHrms() || ! filter_var($employee->email, FILTER_VALIDATE_EMAIL)) {
            $this->outcome($id, 'skipped', 'Employee account or work email requires administrator review.');

            return;
        }
        $mailSettings = app(PayrollMailSettings::class);
        $account = $mailSettings->account();
        if ($account && ! $account->enabled) {
            $this->outcome($id, 'pending', 'The administrator has paused the payroll sending account.');

            return;
        }
        $transport = $account ? 'smtp' : config('mail.mailers.'.config('mail.default').'.transport');
        if (! in_array($transport, ['smtp', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true) && ! (app()->environment('testing') && $transport === 'array')) {
            $this->outcome($id, 'pending', 'Configure a delivery-capable mail transport; log and test transports do not send employee reports.');

            return;
        }
        app(PayrollPayslip::class)->generate($record, $period);
        $record = DB::table('payroll_records')->find($record->id);
        $pdf = Storage::disk('local')->get($record->payslip_path);
        $csv = $this->summary($record);
        $claimed = DB::table('payroll_deliveries')->where('id', $id)->where('status', 'pending')->where('attempts', '<', 3)->update(['status' => 'sending', 'recipient' => $employee->email, 'attempts' => DB::raw('attempts + 1'), 'error' => null, 'updated_at' => now()]);
        if (! $claimed) {
            return;
        }
        try {
            $body = 'Your approved salary slip and personal attendance/leave summary for '.$period->starts_on.' to '.$period->ends_on.' are attached. The summary uses the finalized payroll snapshot. This email does not confirm salary payment. Contact HR with any questions.';
            $callback = function (Message $message) use ($employee, $period, $pdf, $csv, $account): void {
                if ($account) {
                    $message->from($account->from_address, $account->from_name);
                }
                $message->to($employee->email)->subject('Your payroll documents: '.$period->salary_month)
                    ->attachData($pdf, 'salary-slip-'.$period->salary_month.'.pdf', ['mime' => 'application/pdf'])
                    ->attachData($csv, 'attendance-leave-'.$period->salary_month.'.csv', ['mime' => 'text/csv']);
            };
            $sent = $account ? $mailSettings->mailer($account)->raw($body, $callback) : Mail::raw($body, $callback);
            $this->outcome($id, $sent ? 'accepted' : 'uncertain', $sent ? null : 'No transport acknowledgement. Verify provider records before any resend.');
        } catch (\Throwable $error) {
            $rejected = $transport === 'smtp' && $error instanceof UnexpectedResponseException && $error->getCode() >= 400 && $error->getCode() < 600;
            $retry = $rejected && $error->getCode() < 500 && $delivery->attempts + 1 < 3;
            $this->outcome($id, $retry ? 'pending' : ($rejected ? 'failed' : 'uncertain'), $rejected ? 'Mail server rejected this attempt. Review delivery settings.' : 'Delivery acknowledgement is uncertain. Verify provider records before any resend.');
        }
    }

    public function summary(object $record): string
    {
        $snapshot = json_decode($record->snapshot, true, flags: JSON_THROW_ON_ERROR);
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['Date', 'Attendance status', 'Paid leave days', 'Unpaid leave days', 'Absent days', 'Approved overtime minutes'], ',', '"', '');
        foreach ($snapshot['attendance']['days'] as $day) {
            fputcsv($stream, [$day['date'], $day['status'] ?? 'not_eligible', ($day['paid_leave_units'] ?? 0) / 10000, ($day['unpaid_leave_units'] ?? 0) / 10000, ($day['absent_units'] ?? 0) / 10000, $day['approved_overtime_minutes'] ?? 0], ',', '"', '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    private function outcome(int $id, string $status, ?string $error): void
    {
        DB::table('payroll_deliveries')->where('id', $id)->update(['status' => $status, 'error' => $error, 'accepted_at' => $status === 'accepted' ? now() : null, 'updated_at' => now()]);
    }
}
