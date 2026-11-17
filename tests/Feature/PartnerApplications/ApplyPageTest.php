<?php

use App\Http\Controllers\PartnerApplicationController;
use App\Http\Requests\Partners\StorePartnerApplicationRequest;
use App\Settings\FeatureSettings;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;

/*
 * The public "Become a partner" page (Phase 2 contract §7.5): props, closed state, thank-you state, the accessible
 * honeypot markup and the single "Become a partner" link of the public layout.
 */

it('renders the open form with its options for guests', function (): void {
    $this->get(route('partners.apply.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('partners/Apply')
            ->where('applicationsOpen', true)
            ->where('submitted', false)
            ->has('organizationTypes', 10)
            ->where('organizationTypes.0', ['value' => 'company', 'label' => __('enums.organization_type.company')])
            ->has('interests', 6)
            ->where('interests.0.value', 'host_volunteers')
            ->where('consentVersion', config('asr.privacy.consent_version'))
            ->where('rejectedRetentionDays', 180)
            ->where('messageMaxLength', StorePartnerApplicationRequest::MESSAGE_MAX_LENGTH));
});

it('renders the form for signed-in members too', function (): void {
    asStudent();

    $this->get(route('partners.apply.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('applicationsOpen', true));
});

it('labels the options in the visitor language', function (): void {
    $this->withSession(['locale' => 'fr'])
        ->get(route('partners.apply.create'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('organizationTypes.0.label', __('enums.organization_type.company', [], 'fr'))
            ->where('interests.0.label', __('enums.partnership_interest.host_volunteers', [], 'fr')));
});

it('shows the closed state when the partners module is off', function (): void {
    FeatureSettings::fake(['partners' => false]);

    $this->get(route('partners.apply.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('partners/Apply')
            ->where('applicationsOpen', false));
});

it('shows the thank-you state once, right after a submission', function (): void {
    Notification::fake();

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertSessionHas(PartnerApplicationController::SUBMITTED_FLASH, true);

    $this->get(route('partners.apply.create'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('submitted', true));

    $this->get(route('partners.apply.create'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('submitted', false));
});

it('renders the honeypot off-screen, hidden from assistive technologies and out of the tab order', function (): void {
    // The form body is shared with the /for-partners section since Phase 3 (contract §8.3).
    $source = (string) file_get_contents(resource_path('js/components/partners/PartnerApplicationForm.vue'));

    expect(StorePartnerApplicationRequest::HONEYPOT_FIELD)->toBe('homepage')
        ->and(preg_match('/<div class="sr-only" aria-hidden="true">(.*?)<\/div>/s', $source, $wrapper))->toBe(1);

    expect(preg_match('/<input\b[^>]*\bname="homepage"[^>]*\/>/s', $wrapper[1], $input))->toBe(1)
        ->and($input[0])->toContain('tabindex="-1"')
        ->toContain('autocomplete="off"')
        ->toContain('id="partner-homepage"')
        ->and($wrapper[1])->toContain('<label for="partner-homepage">')
        ->toContain("t('partners.apply.fields.honeypot')")
        ->not->toContain('v-show')
        ->not->toContain('v-if')
        ->not->toMatch('/\shidden\b/');
});

it('renders the shared form on the Phase 2 page', function (): void {
    $page = (string) file_get_contents(resource_path('js/pages/partners/Apply.vue'));

    expect($page)->toContain("import PartnerApplicationForm from '@/components/partners/PartnerApplicationForm.vue';")
        ->toContain('<PartnerApplicationForm')
        ->not->toContain('useForm');
});

it('announces the interests group as required to screen readers', function (): void {
    $source = (string) file_get_contents(resource_path('js/components/partners/PartnerApplicationForm.vue'));

    expect(preg_match('/<p id="partner-interests-label"[^>]*>(.*?)<\/p>/s', $source, $label))->toBe(1)
        ->and($label[1])->toContain('<span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span>')
        ->toContain("<span class=\"sr-only\">({{ t('app.required') }})</span>");
});

it('links the form embedded in /for-partners from the public layout', function (): void {
    // Phase 3 (contract §8.3): the public site links the form on the localized partners page, at its #apply anchor.
    $layout = (string) file_get_contents(resource_path('js/layouts/PublicLayout.vue'));

    expect($layout)->toContain('site.urls.for_partners}#apply');
});
