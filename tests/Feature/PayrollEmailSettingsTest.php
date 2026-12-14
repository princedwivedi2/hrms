<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PayrollMailSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class PayrollEmailSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function values(array $overrides = []): array
    {
        return array_replace(['provider' => 'gmail', 'username' => 'payroll@example.test', 'smtp_password' => 'secret-app-password', 'from_address' => 'payroll@example.test', 'from_name' => 'People Team', 'enabled' => 0], $overrides);
    }

    public function test_admin_can_save_encrypted_credentials_and_keep_password_without_exposing_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/payroll/email-settings', $this->values())->assertSessionHasNoErrors();
        $row = DB::table('payroll_mail_settings')->first();
        $this->assertSame('smtp.gmail.com', $row->host);
        $this->assertSame(465, $row->port);
        $this->assertSame('secret-app-password', Crypt::decryptString($row->password));
        $this->assertNotSame('secret-app-password', $row->password);
        $this->post('/payroll/email-settings', $this->values(['smtp_password' => '', 'from_name' => 'Updated Team']))->assertSessionHasNoErrors();
        $this->assertSame($row->password, DB::table('payroll_mail_settings')->value('password'));
        $response = $this->get('/payroll/settings')->assertOk()->assertSee('Payroll email account')->assertSee('Send test email');
        $response->assertDontSee('secret-app-password')->assertDontSee($row->password);
        $this->assertArrayNotHasKey('password', app(PayrollMailSettings::class)->publicSettings());
        $this->assertStringNotContainsString('secret-app-password', json_encode(DB::table('payroll_audits')->get()));
    }

    public function test_other_roles_cannot_change_or_test_sender_accounts(): void
    {
        foreach (['employee', 'manager', 'hr', 'finance'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->post('/payroll/email-settings', $this->values())->assertForbidden();
            $this->post('/payroll/email-settings/test', ['test_recipient' => 'test@example.test'])->assertForbidden();
        }
        $this->assertDatabaseCount('payroll_mail_settings', 0);
    }

    public function test_invalid_settings_do_not_flash_passwords_and_identity_changes_require_new_credentials(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/payroll/email-settings', $this->values(['from_address' => 'invalid']))->assertSessionHasErrors('from_address');
        $this->assertNull(session()->getOldInput('smtp_password'));
        $this->post('/payroll/email-settings', $this->values())->assertSessionHasNoErrors();
        $this->post('/payroll/email-settings', $this->values(['username' => 'different@example.test', 'smtp_password' => '']))->assertSessionHasErrors('smtp_password');
        $this->post('/payroll/email-settings', $this->values(['provider' => 'smtp', 'host' => 'smtp.other.test', 'port' => 587, 'smtp_password' => '']))->assertSessionHasErrors('smtp_password');
        $this->post('/payroll/email-settings', $this->values(['provider' => 'smtp', 'host' => 'localhost', 'port' => 25]))->assertSessionHasErrors(['host', 'port']);
        $this->assertDatabaseHas('payroll_mail_settings', ['username' => 'payroll@example.test', 'host' => 'smtp.gmail.com']);
    }

    public function test_test_email_uses_selected_sender_and_contains_no_payroll_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/payroll/email-settings', $this->values())->assertSessionHasNoErrors();
        $mailer = Mail::mailer('array');
        $settings = Mockery::mock(PayrollMailSettings::class)->makePartial();
        $settings->shouldReceive('mailer')->once()->andReturn($mailer);
        $this->app->instance(PayrollMailSettings::class, $settings);
        $this->post('/payroll/email-settings/test', ['test_recipient' => 'admin@example.test'])->assertSessionHas('success');
        $message = $mailer->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('payroll@example.test', $message->getFrom()[0]->getAddress());
        $this->assertSame('admin@example.test', $message->getTo()[0]->getAddress());
        $this->assertCount(0, $message->getAttachments());
        $this->assertDatabaseHas('payroll_mail_settings', ['test_status' => 'accepted', 'enabled' => 0]);
    }

    public function test_provider_errors_are_sanitized_and_do_not_expose_credentials(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/payroll/email-settings', $this->values())->assertSessionHasNoErrors();
        $settings = Mockery::mock(PayrollMailSettings::class)->makePartial();
        $settings->shouldReceive('mailer')->once()->andThrow(new \RuntimeException('secret-app-password'));
        $this->app->instance(PayrollMailSettings::class, $settings);
        $this->post('/payroll/email-settings/test', ['test_recipient' => 'admin@example.test'])->assertSessionHas('error');
        $this->assertStringNotContainsString('secret-app-password', session('error'));
        $this->assertDatabaseHas('payroll_mail_settings', ['test_status' => 'failed']);
        $this->assertStringNotContainsString('secret-app-password', json_encode(DB::table('payroll_audits')->get()));
    }

    public function test_custom_and_microsoft_accounts_require_encrypted_connections(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/payroll/email-settings', $this->values(['provider' => 'smtp', 'host' => 'mail.example.test', 'port' => 587]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_mail_settings', ['host' => 'mail.example.test', 'port' => 587, 'scheme' => 'smtp']);
        $this->post('/payroll/email-settings', $this->values(['provider' => 'microsoft']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_mail_settings', ['host' => 'smtp.office365.com', 'port' => 587, 'scheme' => 'smtp']);
    }

    public function test_saved_password_is_decrypted_only_for_the_isolated_tls_mailer(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/payroll/email-settings', $this->values())->assertSessionHasNoErrors();
        $mailer = Mail::mailer('array');
        Mail::shouldReceive('build')->once()->withArgs(fn (array $config) => $config['transport'] === 'smtp' && $config['host'] === 'smtp.gmail.com' && $config['port'] === 465 && $config['scheme'] === 'smtps' && $config['username'] === 'payroll@example.test' && $config['password'] === 'secret-app-password' && $config['require_tls'] === true)->andReturn($mailer);
        $settings = app(PayrollMailSettings::class);
        $this->assertSame($mailer, $settings->mailer($settings->account()));
        $this->assertSame('array', config('mail.default'));
    }
}
