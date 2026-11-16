<?php

use App\Http\Controllers\WithdrawPartnerApplicationController;
use App\Models\Activity;
use App\Models\PartnerApplication;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

/*
 * Signed withdrawal link of a partner application (Law 18-07 right, D22): pending applications can be withdrawn
 * (soft delete + one `withdrawn` audit entry without causer); approved, rejected and withdrawn ones get an
 * explanation; tampered and expired signatures are refused.
 */

it('asks a pending applicant to confirm the withdrawal', function (): void {
    $application = PartnerApplication::factory()->create(['organization_name' => 'Coopérative de démonstration']);
    $url = $application->withdrawalUrl();

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('partners/Withdraw')
            ->where('state', 'pending')
            ->where('organizationName', 'Coopérative de démonstration')
            ->where('actionUrl', $url)
            ->where('rejectedRetentionDays', (int) config('asr.partners.rejected_retention_days')));
});

it('withdraws a pending application through the signed link', function (): void {
    $application = PartnerApplication::factory()->create();
    $url = $application->withdrawalUrl();

    $this->post($url)
        ->assertRedirect($url)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('become-partner.flash.withdrawn'));

    expect(PartnerApplication::find($application->id))->toBeNull()
        ->and(PartnerApplication::withTrashed()->find($application->id)?->trashed())->toBeTrue();

    $entries = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $application->getMorphClass())
        ->where('subject_id', $application->id)
        ->where('event', '!=', 'created')
        ->get();

    expect($entries->pluck('event')->all())->toBe([WithdrawPartnerApplicationController::WITHDRAWN_EVENT])
        ->and($entries->first()?->causer_id)->toBeNull()
        ->and($entries->first()?->institution_id)->toBeNull();

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('state', 'withdrawn'));
});

it('records no causer even when someone is signed in on the browser', function (): void {
    asStudent();
    $application = PartnerApplication::factory()->create();

    $this->post($application->withdrawalUrl())->assertSessionHasNoErrors();

    $entry = Activity::query()->withoutGlobalScopes()->where('event', WithdrawPartnerApplicationController::WITHDRAWN_EVENT)->sole();

    expect($entry->causer_id)->toBeNull()
        ->and($entry->causer_type)->toBeNull();
});

it('explains why a reviewed or withdrawn application cannot be withdrawn', function (string $state): void {
    $application = match ($state) {
        'approved' => PartnerApplication::factory()->approved()->create(),
        'rejected' => PartnerApplication::factory()->rejected()->create(),
        'withdrawn' => tap(PartnerApplication::factory()->create())->delete(),
    };

    $this->get($application->withdrawalUrl())
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('partners/Withdraw')
            ->where('state', $state));
})->with(['approved', 'rejected', 'withdrawn']);

it('points approved applicants to the privacy page of their partner space', function (): void {
    $application = PartnerApplication::factory()->approved()->create();

    $this->get($application->withdrawalUrl())
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('privacyUrl', route('filament.partner.pages.privacy')));
});

it('refuses to withdraw an application that is no longer pending', function (string $state): void {
    $application = match ($state) {
        'approved' => PartnerApplication::factory()->approved()->create(),
        'rejected' => PartnerApplication::factory()->rejected()->create(),
        'withdrawn' => tap(PartnerApplication::factory()->create())->delete(),
    };
    $url = $application->withdrawalUrl();

    $this->from($url)
        ->post($url)
        ->assertRedirect($url)
        ->assertSessionHasErrors(['application' => __('become-partner.validation.not_pending')]);

    expect(Activity::query()->withoutGlobalScopes()->where('event', WithdrawPartnerApplicationController::WITHDRAWN_EVENT)->exists())->toBeFalse();

    if ($state !== 'withdrawn') {
        expect($application->fresh()?->trashed())->toBeFalse();
    }
})->with(['approved', 'rejected', 'withdrawn']);

it('refuses tampered and expired links', function (): void {
    $application = PartnerApplication::factory()->create();
    $other = PartnerApplication::factory()->create();
    $url = $application->withdrawalUrl();

    $this->get($url.'0')->assertForbidden();
    $this->get(str_replace($application->uuid, $other->uuid, $url))->assertForbidden();
    $this->post(str_replace($application->uuid, $other->uuid, $url))->assertForbidden();
    $this->get(route('partners.withdraw.show', ['application' => $application->uuid]))->assertForbidden();

    $this->travel((int) config('asr.partners.withdraw_link_days') + 1)->days();

    $this->get($url)->assertForbidden();
    $this->post($url)->assertForbidden();

    expect(PartnerApplication::count())->toBe(2);
});

it('answers 404 for a signed link to an application that no longer exists', function (): void {
    $url = URL::temporarySignedRoute('partners.withdraw.show', now()->addDay(), ['application' => (string) Str::uuid7()]);

    $this->get($url)->assertNotFound();
    $this->post($url)->assertNotFound();
});

it('moves focus to the result heading once the confirmation form is removed', function (): void {
    $source = (string) file_get_contents(resource_path('js/pages/partners/Withdraw.vue'));

    expect(preg_match('/<h2\b[^>]*\bref="resultHeading"[^>]*>/s', $source, $heading))->toBe(1)
        ->and($heading[0])->toContain('tabindex="-1"')
        ->toContain('outline-none')
        ->and($source)->toContain("useTemplateRef<HTMLElement>('resultHeading')")
        ->toMatch('/watch\(\s*\(\) => props\.state,/')
        ->toContain('resultHeading.value?.focus()');
});
