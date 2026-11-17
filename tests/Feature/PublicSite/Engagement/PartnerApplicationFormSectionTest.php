<?php

use App\Enums\ConversionEventType;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Http\Controllers\PartnerApplicationController;
use App\Listeners\PublicSite\RecordPartnerApplicationConversion;
use App\Models\PageSection;
use App\Models\PartnerApplication;
use App\Models\PublicPage;
use App\Support\Partners\PartnerApplicationFormProps;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\Sections\Presenters\PartnerApplicationFormPresenter;
use App\Support\PublicSite\Sections\SectionContext;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;
use Tests\Feature\PublicSite\Engagement\Support\FakeConversionRecorder;

/*
 * The Phase 2 partner form embedded in /for-partners#apply (Phase 3 contract §8.3): the section's props are the Phase 2
 * page's (one shared class), a submission from the localized page comes back to it with the success flash, the
 * return address is allowlisted, the honeypot stores nothing, and the conversion is counted.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    $this->recorder = FakeConversionRecorder::bind();
});

function partnerFormSection(): PageSection
{
    return PublicPage::for(PublicPageKey::ForPartners)->sections()->where('type', SectionType::PartnerApplicationForm->value)->sole();
}

it('gives the section the same props as the Phase 2 page', function (): void {
    $pageProps = $this->get(route('partners.apply.create'))->viewData('page')['props'];
    $expectedForPage = app(PartnerApplicationFormProps::class)();

    $section = app(PartnerApplicationFormPresenter::class)->present(partnerFormSection(), new SectionContext(PublicPageKey::ForPartners, Locale::Ar));
    app()->setLocale('ar');
    $expected = app(PartnerApplicationFormProps::class)();

    expect($section->data)->toMatchArray($expected)
        ->and(array_intersect_key($pageProps, $expectedForPage))->toEqual($expectedForPage)
        ->and($section->data['redirect_to'])->toBe(LocalizedUrl::page(PublicPageKey::ForPartners, Locale::Ar));
});

it('labels the options in the page language', function (): void {
    app()->setLocale('ar');

    $data = app(PartnerApplicationFormPresenter::class)
        ->present(partnerFormSection(), new SectionContext(PublicPageKey::ForPartners, Locale::Fr))
        ->data;

    expect($data['organizationTypes'][0]['label'])->toBe(__('enums.organization_type.company', [], 'fr'))
        ->and($data['interests'][0]['label'])->toBe(__('enums.partnership_interest.host_volunteers', [], 'fr'))
        ->and($data['redirect_to'])->toBe(LocalizedUrl::page(PublicPageKey::ForPartners, Locale::Fr))
        ->and(app()->getLocale())->toBe('ar');
});

it('renders the form section on /fr/for-partners at the apply anchor', function (): void {
    $this->get('/fr/for-partners')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/Page', false)
            ->where('sections', fn ($sections): bool => collect($sections)->contains(
                fn (array $section): bool => $section['type'] === 'partner_application_form'
                    && $section['anchor'] === 'apply'
                    && $section['data']['redirect_to'] === LocalizedUrl::page(PublicPageKey::ForPartners, Locale::Fr)
                    && $section['data']['applicationsOpen'] === true,
            )));
});

it('comes back to /fr/for-partners with the success flash after a valid application', function (): void {
    $target = LocalizedUrl::page(PublicPageKey::ForPartners, Locale::Fr);

    $this->from($target)
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['redirect_to' => $target]))
        ->assertRedirect($target)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('become-partner.flash.submitted'))
        ->assertSessionHas(PartnerApplicationController::SUBMITTED_FLASH, true);

    expect(PartnerApplication::query()->count())->toBe(1)
        ->and($this->recorder->types())->toBe([ConversionEventType::PartnerApplicationSubmitted])
        ->and($this->recorder->events[0]['attributes'])->toBe([
            'page' => PublicPageKey::ForPartners->value,
            'placement' => RecordPartnerApplicationConversion::PLACEMENT_EMBEDDED,
        ]);
});

it('ignores a return address that is not the partners page', function (string $target): void {
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['redirect_to' => $target]))
        ->assertRedirect(route('partners.apply.create'));
})->with([
    'another site' => ['https://evil.example.com/for-partners'],
    'another page' => [fn (): string => LocalizedUrl::page(PublicPageKey::Contact, Locale::Fr)],
    'protocol-relative' => ['//evil.example.com'],
]);

it('answers a bot that fills the honeypot like a person, from the embedded form too, and stores nothing', function (): void {
    $target = LocalizedUrl::page(PublicPageKey::ForPartners, Locale::En);

    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['homepage' => 'https://spam.example.com', 'redirect_to' => $target]))
        ->assertRedirect($target)
        ->assertSessionHas('success', __('become-partner.flash.submitted'));

    expect(PartnerApplication::query()->count())->toBe(0)
        ->and($this->recorder->events)->toBe([]);
});

it('counts applications sent from the stand-alone page with its own placement', function (): void {
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid())
        ->assertRedirect(route('partners.apply.create'));

    expect($this->recorder->events)->toHaveCount(1)
        ->and($this->recorder->events[0]['attributes'])->toBe([
            'page' => null,
            'placement' => RecordPartnerApplicationConversion::PLACEMENT_PAGE,
        ]);
});

it('does not count applications created outside a web request', function (): void {
    PartnerApplication::factory()->create();

    expect($this->recorder->events)->toBe([]);
});
