<?php

namespace Tests\Feature;

use App\Models\User;
use Luany\Framework\Testing\TestCase;
use Luany\Framework\Testing\TestResponse;

/** The account flows, through the whole application. */
class AccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();
        $this->forgetAttempts();
    }

    protected function tearDown(): void
    {
        $this->forgetAttempts(); // or they would count when you try the forms by hand
        parent::tearDown();
    }

    private function forgetAttempts(): void
    {
        foreach (glob(app()->storagePath('rate-limits/*')) ?: [] as $file) {
            unlink($file);
        }
    }

    public function test_home_page_invites_visitors_to_create_an_account(): void
    {
        $this->get('/')->assertOk()->assertSee('has accounts.')->assertSeeHtml('href="/register"');
    }

    public function test_registration_sends_the_verification_email_and_the_link_verifies(): void
    {
        $this->register()->assertRedirect('/dashboard');

        $this->assertNotSame('secret-123', User::firstWhere('email', 'ana@example.com')?->password, 'the password is hashed');
        $this->get('/dashboard')->assertRedirect('/email/verify-notice');
        $this->get('/email/verify-notice')->assertOk()->assertSee('ana@example.com');

        $this->assertSame('Confirm your email', $this->emails()[0]->subject);
        $this->get($this->linkInLastEmail())->assertHeader('Referrer-Policy', 'no-referrer')->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Hello, Ana Gola')->assertSee('Email confirmed. Thank you!');
        $this->get('/email/verify-notice')->assertRedirect('/dashboard');
    }

    public function test_the_verification_email_can_be_sent_again(): void
    {
        $this->register();
        $this->post('/email/resend')->assertRedirect('/email/verify-notice');

        $this->assertCount(2, $this->emails());
    }

    public function test_a_changed_verification_link_is_refused(): void
    {
        $this->register();
        $link = $this->linkInLastEmail();

        $this->get(str_replace('id=1', 'id=2', $link))->assertForbidden()->assertSee('Invalid or expired link.');
        $this->get($link . 'x')->assertForbidden();
        $this->assertFalse(User::find(1)->hasVerifiedEmail());
    }

    public function test_a_registration_with_errors_goes_back_to_the_form(): void
    {
        $this->post('/register', ['name' => '', 'email' => 'not-an-email', 'password' => 'short', 'password_confirmation' => 'other'])
            ->assertRedirect('/register')
            ->assertInvalid(['name', 'email', 'password']);

        $this->get('/register')->assertSeeHtml('value="not-an-email"')->assertSeeHtml('class="error"')->assertDontSee('short"');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_email_has_one_account_in_any_case(): void
    {
        $this->register();
        $this->post('/logout');

        $this->register(['email' => ' ANA@Example.com '])->assertRedirect('/register')->assertInvalid('email');
        $this->assertDatabaseCount('users', 1);

        $this->login(' Ana@EXAMPLE.com ', 'secret-123')->assertRedirect('/dashboard');
    }

    public function test_log_in_and_log_out(): void
    {
        $this->register();
        $this->post('/logout')->assertRedirect('/');
        $this->get('/email/verify-notice')->assertRedirect('/login');

        $this->login('ana@example.com', 'wrong')->assertRedirect('/login');
        $this->get('/login')->assertSee('The email or the password is not correct.')->assertSeeHtml('value="ana@example.com"');

        $this->login('ana@example.com', 'secret-123')->assertRedirect('/email/verify-notice');
        $this->get('/login')->assertRedirect('/dashboard');
    }

    public function test_password_reset(): void
    {
        $this->register();
        $this->post('/logout');

        $this->post('/forgot-password', ['email' => 'ana@example.com'])->assertRedirect('/forgot-password');
        $this->get('/forgot-password')->assertSee('If the email is registered');

        $link = $this->linkInLastEmail();
        $this->get($link)->assertOk()->assertSeeHtml('name="token"')->assertSeeHtml('value="ana@example.com"');

        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $new = ['password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'];
        $this->post('/reset-password', $query + ['password' => 'x', 'password_confirmation' => 'x'])->assertRedirect($link);
        $this->post('/reset-password', $query + $new)->assertRedirect('/login');
        $this->post('/reset-password', $query + $new)->assertRedirect('/forgot-password'); // once only

        $this->login('ana@example.com', 'secret-123')->assertRedirect('/login');
        $this->login('ana@example.com', 'new-secret-1')->assertRedirect('/dashboard');
    }

    public function test_an_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertRedirect('/forgot-password');

        $this->get('/forgot-password')->assertSee('If the email is registered');
        $this->assertSame([], $this->emails());
    }

    public function test_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login('ana@example.com', 'wrong')->assertRedirect('/login');
        }

        $response = $this->login('ana@example.com', 'wrong')->assertStatus(429)->assertSee('Too many requests')->assertSee('Too many attempts')->assertSeeHtml('class="error-page"');
        $this->assertGreaterThan(0, (int) $response->header('Retry-After'));
        $this->json('POST', '/login', [])->assertStatus(429)->assertJsonPath('message', 'Too many attempts. Wait a moment and try again.');
        $this->post('/forgot-password', ['email' => 'ana@example.com'])->assertRedirect('/forgot-password');
    }

    public function test_error_pages_look_like_the_application(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
        $this->withoutCsrfToken()->post('/login')->assertStatus(419)->assertSee('This page has expired');
    }

    /** Visitors and crawlers that only read get no session: no file, no cookie. */
    public function test_only_pages_with_a_form_open_a_session(): void
    {
        $this->get('/');
        $this->assertFalse(session()->has('_csrf_token'));

        $this->get('/login');
        $this->assertTrue(session()->has('_csrf_token'));
    }

    /** @param array<string, string> $data */
    private function register(array $data = []): TestResponse
    {
        return $this->post('/register', $data + [
            'name' => 'Ana Gola', 'email' => 'ana@example.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123',
        ]);
    }

    private function login(string $email, string $password): TestResponse
    {
        return $this->post('/login', ['email' => $email, 'password' => $password]);
    }

    /** Path and query of the link in the last email. */
    private function linkInLastEmail(): string
    {
        $emails = $this->emails();
        $this->assertNotEmpty($emails, 'no email was sent');
        $this->assertSame(1, preg_match('#href="https?://[^/"]+([^"]+)"#', end($emails)->html, $match), 'no link in the email');

        return html_entity_decode($match[1]);
    }
}
