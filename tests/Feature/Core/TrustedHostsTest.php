<?php

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;

use function Pest\Laravel\post;

/*
 * Host header poisoning (bootstrap/app.php, ADR-018): outside the local and testing environments only the host of
 * APP_URL is trusted, so a password reset link cannot point to another host. TrustHosts is skipped while tests run,
 * so the requests below are sent in the production environment; the trusted host patterns it sets are static on the
 * request class and are cleared after each test.
 */

beforeEach(function (): void {
    config(['app.url' => 'https://asr.example.org']);
});

afterEach(function (): void {
    Request::setTrustedHosts([]);
});

/**
 * Ask for a password reset link as production would receive it. The Sec-Fetch-Site header passes the CSRF check
 * (PreventRequestForgery), as any scripted client can send it.
 */
function trustedHostsRequestResetLink(string $origin, string $email): TestResponse
{
    app()->detectEnvironment(fn (): string => 'production');

    return post($origin.route('password.email', [], false), ['email' => $email], ['Sec-Fetch-Site' => 'same-origin']);
}

/**
 * Messages delivered by the array mailer of the test environment (phpunit.xml: MAIL_MAILER=array).
 *
 * @return Collection<int, SentMessage>
 */
function trustedHostsSentMessages(): Collection
{
    return Mail::mailer()->getSymfonyTransport()->messages();
}

it('answers 400 to a password reset request sent with an untrusted Host header', function (string $host): void {
    $student = createUser(Role::Student);

    trustedHostsRequestResetLink("https://{$host}", $student->email)->assertBadRequest();

    expect(trustedHostsSentMessages())->toBeEmpty();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $student->email]);
})->with([
    'foreign host' => ['evil.example'],
    'look-alike suffix' => ['asr.example.org.evil.example'],
    'subdomain' => ['mail.asr.example.org'],
]);

it('e-mails a reset link on the host of the application URL', function (): void {
    $student = createUser(Role::Student);

    trustedHostsRequestResetLink('https://asr.example.org', $student->email)->assertRedirect();

    $message = trustedHostsSentMessages()->sole()->getOriginalMessage();

    expect($message)->toBeInstanceOf(Email::class)
        ->and($message->getHtmlBody())->toContain('https://asr.example.org/reset-password/');
});
