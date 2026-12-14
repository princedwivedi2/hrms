<?php

namespace App\Support;

use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PayrollMailSettings
{
    public function account(): ?object
    {
        return DB::table('payroll_mail_settings')->find(1);
    }

    /** @return array<string, mixed> */
    public function publicSettings(): array
    {
        $account = $this->account();
        if (! $account) {
            return ['provider' => 'gmail', 'host' => '', 'port' => 465, 'scheme' => 'smtps', 'username' => '', 'from_address' => '', 'from_name' => config('app.name'), 'enabled' => false, 'password_saved' => false, 'tested_at' => null, 'test_status' => null];
        }
        $settings = (array) $account;
        unset($settings['password'], $settings['revision']);

        return $settings + ['password_saved' => true];
    }

    public function mailer(object $account): Mailer
    {
        return Mail::build(['transport' => 'smtp', 'host' => $account->host, 'port' => (int) $account->port, 'scheme' => $account->scheme, 'username' => $account->username, 'password' => Crypt::decryptString($account->password), 'timeout' => 20, 'require_tls' => true]);
    }
}
