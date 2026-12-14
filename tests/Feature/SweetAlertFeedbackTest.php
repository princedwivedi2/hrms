<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SweetAlertFeedbackTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['success'])]
    #[TestWith(['error'])]
    #[TestWith(['warning'])]
    #[TestWith(['info'])]
    public function test_feedback_is_available_as_escaped_text_for_dialogs_and_without_javascript(string $type): void
    {
        $message = '<img src=x onerror=alert(1)> "Saved" & reviewed';
        $this->actingAs(User::factory()->create())
            ->withSession([$type => $message])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-flash-alert="'.$type.'"', false)
            ->assertSee($message)
            ->assertDontSee($message, false)
            ->assertDontSee('id="confirmActionModal"', false);
    }

    public function test_validation_details_remain_visible_and_escaped_for_form_correction(): void
    {
        $message = '<script>alert("invalid")</script> is not a valid name.';
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['name' => $message]));
        $this->view('auth.login', ['errors' => $errors])
            ->assertSee('id="validation-summary"', false)
            ->assertSee('Please check the form.')
            ->assertSee($message)
            ->assertDontSee($message, false);
    }

    public function test_invalid_login_redirect_displays_validation_feedback(): void
    {
        $this->from('/login')->post('/login', [])->assertRedirect('/login');
        $this->get('/login')->assertOk()
            ->assertSee('id="validation-summary"', false)
            ->assertSee('The email field is required.')
            ->assertSee('The password field is required.');
    }
}
