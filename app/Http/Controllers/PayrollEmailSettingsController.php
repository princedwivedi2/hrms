<?php

namespace App\Http\Controllers;

use App\Support\PayrollMailSettings;
use App\Support\PayrollPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PayrollEmailSettingsController extends Controller
{
    public function save(Request $request, PayrollMailSettings $settings, PayrollPolicy $policy): RedirectResponse
    {
        Gate::authorize('payroll.settings');
        $data = $request->validate([
            'provider' => ['required', 'in:gmail,microsoft,smtp'],
            'host' => ['nullable', 'required_if:provider,smtp', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]*[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/'],
            'port' => ['nullable', 'required_if:provider,smtp', 'integer', 'in:465,587'],
            'username' => ['required', 'email', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:1000'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:150'],
            'enabled' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $settings, $policy, $data): void {
            DB::table('payroll_settings')->where('id', 1)->lockForUpdate()->first();
            $before = $settings->account();
            $changedIdentity = ! $before || $before->provider !== $data['provider'] || $before->username !== $data['username'] || ($data['provider'] === 'smtp' && ($before->host !== $data['host'] || (int) $before->port !== (int) $data['port']));
            if (! $request->filled('smtp_password') && $changedIdentity) {
                throw ValidationException::withMessages(['smtp_password' => 'Enter a password for this sending account.']);
            }
            [$host, $port] = match ($data['provider']) {
                'gmail' => ['smtp.gmail.com', 465], 'microsoft' => ['smtp.office365.com', 587], default => [$data['host'], (int) $data['port']],
            };
            DB::table('payroll_mail_settings')->updateOrInsert(['id' => 1], [
                'provider' => $data['provider'], 'host' => $host, 'port' => $port, 'scheme' => $port === 465 ? 'smtps' : 'smtp',
                'username' => $data['username'], 'password' => $request->filled('smtp_password') ? Crypt::encryptString($data['smtp_password']) : $before->password,
                'from_address' => $data['from_address'], 'from_name' => $data['from_name'], 'enabled' => (bool) $data['enabled'],
                'revision' => (string) Str::uuid(), 'tested_at' => null, 'test_status' => null, 'created_at' => $before?->created_at ?? now(), 'updated_at' => now(),
            ]);
            $policy->audit(null, null, $request->user(), 'email_sender_updated', 'Administrator updated the payroll sending account.', [], ['provider' => $data['provider'], 'enabled' => (bool) $data['enabled'], 'password_changed' => $request->filled('smtp_password')]);
        });

        return back()->with('success', 'Payroll email settings saved. Use Send test email to check the account.');
    }

    public function test(Request $request, PayrollMailSettings $settings, PayrollPolicy $policy): RedirectResponse
    {
        Gate::authorize('payroll.settings');
        $data = $request->validate(['test_recipient' => ['required', 'email', 'max:255']]);
        $account = $settings->account();
        if (! $account) {
            throw ValidationException::withMessages(['email_settings' => 'Save a sending account before testing.']);
        }
        try {
            $sent = $settings->mailer($account)->raw('This is a test of your HRMS payroll email configuration. No employee or salary data is included.', function (Message $message) use ($account, $data): void {
                $message->from($account->from_address, $account->from_name)->to($data['test_recipient'])->subject('HRMS payroll email test');
            });
            $status = $sent ? 'accepted' : 'uncertain';
        } catch (\Throwable) {
            $status = 'failed';
        }
        DB::table('payroll_mail_settings')->where('id', 1)->where('revision', $account->revision)->update(['tested_at' => now(), 'test_status' => $status]);
        $policy->audit(null, null, $request->user(), 'email_sender_tested', 'Administrator tested the payroll sending account.', [], ['status' => $status]);

        return back()->with($status === 'accepted' ? 'success' : 'error', $status === 'accepted' ? 'The mail server accepted the test email. Check the recipient inbox and spam folder.' : 'The test could not confirm acceptance. Check the account, password and provider SMTP permissions.');
    }
}
