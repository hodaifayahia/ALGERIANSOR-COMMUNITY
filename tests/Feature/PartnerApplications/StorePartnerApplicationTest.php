<?php

use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnershipInterest;
use App\Http\Controllers\PartnerApplicationController;
use App\Models\PartnerApplication;
use App\Notifications\Partners\NewPartnerApplication;
use App\Notifications\Partners\PartnerApplicationReceived;
use App\Settings\FeatureSettings;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;

/*
 * Submitting the public "Become a partner" form (Phase 2 contract §7.5, D16): storage, validation, the honeypot,
 * one pending application per e-mail address and the feature flag.
 */

beforeEach(function (): void {
    Notification::fake();
});

it('stores a pending application with the visitor locale and the consent', function (): void {
    $this->freezeSecond();

    $this->withSession(['locale' => 'fr'])
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid([
            'contact_email' => '  Samira.Test@Example.COM ',
            'organization_name' => '  Coopérative   de démonstration ',
        ]))
        ->assertRedirect(route('partners.apply.create'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('become-partner.flash.submitted', [], 'fr'))
        ->assertSessionHas(PartnerApplicationController::SUBMITTED_FLASH, true);

    $application = PartnerApplication::sole();

    expect($application->status)->toBe(PartnerApplicationStatus::Pending)
        ->and($application->organization_name)->toBe('Coopérative de démonstration')
        ->and($application->contact_email)->toBe('samira.test@example.com')
        ->and($application->contact_name_ar)->toBe('سميرة تجريبية')
        ->and($application->contact_phone)->toBe('+213 29 88 12 34')
        ->and($application->interests->all())->toBe([PartnershipInterest::HostVolunteers, PartnershipInterest::Expertise])
        ->and($application->locale)->toBe('fr')
        ->and($application->privacy_consent_at?->equalTo(now()))->toBeTrue()
        ->and($application->terms_accepted_at?->equalTo(now()))->toBeTrue()
        ->and($application->consent_version)->toBe(config('asr.privacy.consent_version'))
        ->and($application->reviewed_by)->toBeNull()
        ->and($application->organization_id)->toBeNull()
        ->and($application->user_id)->toBeNull();
});

it('stores the optional fields as null when they are left empty', function (): void {
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid([
        'website' => '',
        'city' => '',
        'contact_name_ar' => '',
        'contact_role' => '',
        'contact_phone' => '',
        'message' => '',
    ]))->assertSessionHasNoErrors();

    $application = PartnerApplication::sole();

    expect($application->only(['website', 'city', 'contact_name_ar', 'contact_role', 'contact_phone', 'message']))
        ->each->toBeNull();
});

it('accepts applications from signed-in members', function (): void {
    asStudent();

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertRedirect(route('partners.apply.create'))
        ->assertSessionHasNoErrors();

    expect(PartnerApplication::count())->toBe(1);
});

it('accepts international and landline phone numbers', function (string $phone): void {
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['contact_phone' => $phone]))
        ->assertSessionHasNoErrors();

    expect(PartnerApplication::sole()->contact_phone)->toBe($phone);
})->with([
    'Algerian landline' => '029 88 12 34',
    'Algerian mobile' => '0661 23 45 67',
    'international' => '+33 1 23 45 67 89',
    'switchboard with brackets' => '(029) 88-12.34',
]);

it('rejects invalid submissions', function (array $overrides, string $field): void {
    $this->from(route('partners.apply.create'))
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid($overrides))
        ->assertRedirect(route('partners.apply.create'))
        ->assertSessionHasErrors($field);

    expect(PartnerApplication::count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'missing organisation name' => [['organization_name' => ''], 'organization_name'],
    'organisation name too short' => [['organization_name' => 'A'], 'organization_name'],
    'organisation name too long' => [['organization_name' => str_repeat('a', 201)], 'organization_name'],
    'unknown organisation type' => [['organization_type' => 'castle'], 'organization_type'],
    'missing organisation type' => [['organization_type' => null], 'organization_type'],
    'website without scheme' => [['website' => 'cooperative.example.com'], 'website'],
    'website with another scheme' => [['website' => 'ftp://cooperative.example.com'], 'website'],
    'city too long' => [['city' => str_repeat('a', 121)], 'city'],
    'missing contact name' => [['contact_name' => ''], 'contact_name'],
    'contact name too short' => [['contact_name' => 'Al'], 'contact_name'],
    'Arabic name in Latin letters' => [['contact_name_ar' => 'Samira'], 'contact_name_ar'],
    'contact role too long' => [['contact_role' => str_repeat('a', 121)], 'contact_role'],
    'missing e-mail' => [['contact_email' => ''], 'contact_email'],
    'invalid e-mail' => [['contact_email' => 'not-an-email'], 'contact_email'],
    'phone with letters' => [['contact_phone' => '0661 ab 45 67'], 'contact_phone'],
    'phone too short' => [['contact_phone' => '12 34'], 'contact_phone'],
    'no contribution' => [['interests' => []], 'interests'],
    'unknown contribution' => [['interests' => ['buy_shares']], 'interests.0'],
    'repeated contribution' => [['interests' => ['sponsor', 'sponsor']], 'interests.0'],
    'contributions not a list' => [['interests' => 'sponsor'], 'interests'],
    'message too long' => [['message' => str_repeat('a', 2001)], 'message'],
    'privacy consent missing' => [['privacy_consent' => false], 'privacy_consent'],
    'terms not accepted' => [['terms' => false], 'terms'],
]);

it('explains validation errors in the visitor language', function (): void {
    $this->withSession(['locale' => 'ar'])
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid([
            'interests' => [],
            'privacy_consent' => false,
            'contact_name_ar' => 'Samira',
        ]))
        ->assertSessionHasErrors([
            'interests' => __('become-partner.validation.interests_required', [], 'ar'),
            'privacy_consent' => __('become-partner.validation.privacy_consent', [], 'ar'),
            'contact_name_ar' => __('become-partner.validation.contact_name_ar_script', [], 'ar'),
        ]);
});

it('refuses a second pending application with the same e-mail address, whatever its case', function (): void {
    PartnerApplication::factory()->create(['contact_email' => 'samira.test@example.com']);

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['contact_email' => 'SAMIRA.test@example.com']))
        ->assertSessionHasErrors(['contact_email' => __('become-partner.validation.contact_email_pending')]);

    expect(PartnerApplication::count())->toBe(1);
});

it('accepts a new application once the previous one is closed', function (string $state): void {
    $previous = PartnerApplication::factory()->create(['contact_email' => 'samira.test@example.com']);

    match ($state) {
        'rejected' => $previous->forceFill(['status' => PartnerApplicationStatus::Rejected])->save(),
        'approved' => $previous->forceFill(['status' => PartnerApplicationStatus::Approved])->save(),
        'withdrawn' => $previous->delete(),
    };

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertSessionHasNoErrors();

    expect(PartnerApplication::pending()->count())->toBe(1);
})->with(['rejected', 'approved', 'withdrawn']);

it('drops a submission that fills the honeypot without telling the sender', function (): void {
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['homepage' => 'https://spam.example.com']))
        ->assertRedirect(route('partners.apply.create'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('become-partner.flash.submitted'))
        ->assertSessionHas(PartnerApplicationController::SUBMITTED_FLASH, true);

    expect(PartnerApplication::count())->toBe(0);
    Notification::assertNothingSent();
});

it('answers a filled honeypot with the same success even when the rest is invalid', function (): void {
    $this->post(route('partners.apply.store'), ['homepage' => 'spam'])
        ->assertRedirect(route('partners.apply.create'))
        ->assertSessionHasNoErrors();

    expect(PartnerApplication::count())->toBe(0);
});

it('refuses submissions while the partners module is off', function (): void {
    FeatureSettings::fake(['partners' => false]);

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertForbidden();

    expect(PartnerApplication::count())->toBe(0);
    Notification::assertNothingSent();
});

it('acknowledges the application to the applicant even when no reviewer exists', function (): void {
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertSessionHasNoErrors();

    Notification::assertSentTo(PartnerApplication::sole(), PartnerApplicationReceived::class);
    Notification::assertCount(1);
    Notification::assertNotSentTo(PartnerApplication::sole(), NewPartnerApplication::class);
});
