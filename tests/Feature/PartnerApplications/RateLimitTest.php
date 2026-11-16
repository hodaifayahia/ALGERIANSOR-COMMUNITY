<?php

use App\Enums\PartnerApplicationStatus;
use App\Http\Controllers\PartnerApplicationController;
use App\Models\PartnerApplication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;

/*
 * Anti-spam limits of the public partner form (D16): successful submissions are counted per IP address (per hour) and
 * per e-mail address (per day), so typing mistakes never lock an applicant out; every request also counts towards a
 * loose limit per IP address (route throttle `partner-application`).
 */

beforeEach(function (): void {
    Notification::fake();
});

function submitPartnerApplication(string $email, string $ip = '203.0.113.10'): TestResponse
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->from(route('partners.apply.create'))
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['contact_email' => $email]));
}

it('refuses the fourth successful application from one IP address within an hour', function (): void {
    foreach (['one', 'two', 'three'] as $name) {
        submitPartnerApplication("{$name}@example.com")->assertSessionHasNoErrors();
    }

    submitPartnerApplication('four@example.com')
        ->assertSessionHasErrors(['contact_email' => __('become-partner.validation.rate_limited')]);

    expect(PartnerApplication::count())->toBe(3);

    submitPartnerApplication('four@example.com', '203.0.113.99')->assertSessionHasNoErrors();

    $this->travel(61)->minutes();

    submitPartnerApplication('five@example.com')->assertSessionHasNoErrors();

    expect(PartnerApplication::count())->toBe(5);
});

it('never locks out an applicant who only made mistakes', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['contact_email' => 'not-an-email']))
            ->assertSessionHasErrors('contact_email');
    }

    foreach (['one', 'two', 'three'] as $name) {
        submitPartnerApplication("{$name}@example.com")->assertSessionHasNoErrors();
    }

    expect(PartnerApplication::count())->toBe(3);
});

it('does not count dropped honeypot submissions', function (): void {
    foreach (range(1, 4) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['homepage' => 'spam']));
    }

    submitPartnerApplication('one@example.com')->assertSessionHasNoErrors();

    expect(PartnerApplication::count())->toBe(1);
});

it('limits successful applications per e-mail address and day, whatever the IP address', function (): void {
    foreach (['203.0.113.1', '203.0.113.2', '203.0.113.3'] as $ip) {
        submitPartnerApplication('Samira.Test@example.com', $ip)->assertSessionHasNoErrors();

        // Close the application, so that the "one pending application per e-mail" rule does not apply.
        PartnerApplication::query()->pending()->sole()->forceFill(['status' => PartnerApplicationStatus::Rejected])->save();
    }

    submitPartnerApplication('samira.test@example.com', '203.0.113.4')
        ->assertSessionHasErrors(['contact_email' => __('become-partner.validation.rate_limited')]);

    expect(PartnerApplication::count())->toBe(3);

    $this->travel(25)->hours();

    submitPartnerApplication('samira.test@example.com', '203.0.113.5')->assertSessionHasNoErrors();
});

it('never keeps the applicant IP address in clear in the cache store', function (): void {
    submitPartnerApplication('one@example.com', '203.0.113.10')->assertSessionHasNoErrors();

    $ipKey = PartnerApplicationController::ipKey('203.0.113.10');

    expect($ipKey)->not->toContain('203.0.113.10')
        ->and($ipKey)->not->toBe(PartnerApplicationController::ipKey('203.0.113.11'))
        ->and(Cache::get($ipKey))->toBe(1)
        ->and(Cache::has('partner-application-ip|203.0.113.10'))->toBeFalse();
});

it('answers too many requests from one IP address with 429', function (): void {
    $limit = (int) config('asr.partners.request_limit_per_hour');

    foreach (range(1, $limit) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->post(route('partners.apply.store'), ['contact_email' => 'not-an-email'])
            ->assertRedirect();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertTooManyRequests();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertSessionHasNoErrors();

    expect(PartnerApplication::count())->toBe(1);
});
