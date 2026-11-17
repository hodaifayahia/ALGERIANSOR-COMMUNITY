<?php

use App\Enums\ContactCategory;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Settings\CompanyProfileSettings;
use App\Settings\GeneralSettings;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\Sections\Presenters\ContactDetailsPresenter;
use App\Support\PublicSite\Sections\Presenters\ContactFormPresenter;
use App\Support\PublicSite\Sections\Presenters\NewsletterSignupPresenter;
use App\Support\PublicSite\Sections\Presenters\NewsSocialPresenter;
use App\Support\PublicSite\Sections\SectionContext;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\PublicSite\Engagement\Support\FakeNewsProvider;

/*
 * Presenters of the engagement sections (Phase 3 contract §3.2, §3.4, §13.1 T5): news_social (FeaturedContent first,
 * then showcase only in the showcase environments, else empty; the manual latest video; safe social links),
 * contact_details (press variant, social links only when filled and safe, map link from coordinates), contact_form
 * and newsletter_signup.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

function engagementSection(PublicPageKey $page, SectionType $type): PageSection
{
    return PublicPage::for($page)->sections()->where('type', $type->value)->sole();
}

/**
 * @param  array<string, mixed>  $values
 */
function engagementGeneralSettings(array $values): void
{
    $settings = app(GeneralSettings::class);

    foreach ($values as $property => $value) {
        $settings->{$property} = $value;
    }

    $settings->save();
}

/**
 * @param  array<string, mixed>  $values
 */
function engagementCompanyProfile(array $values): void
{
    $settings = app(CompanyProfileSettings::class);

    foreach ($values as $property => $value) {
        $settings->{$property} = $value;
    }

    $settings->save();
}

it('shows the module news first, with safe and localized links and the language of fallback texts', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    app(FeaturedContent::class)->extend(FeaturedContent::NEWS, FakeNewsProvider::class);

    $payload = app(NewsSocialPresenter::class)->present(
        engagementSection(PublicPageKey::Home, SectionType::NewsSocial),
        new SectionContext(PublicPageKey::Home, Locale::Fr),
    );

    expect($payload->source)->toBe(SectionSource::Live)
        ->and($payload->data['news'])->toHaveCount(2)
        ->and($payload->data['news'][0])->toMatchArray([
            'key' => 'live-1',
            'title' => 'Actualité réelle',
            'excerpt' => 'ملخص بالعربية',
            'excerpt_lang' => 'ar',
            'url' => '/fr/about',
        ])
        ->and($payload->data['news'][1]['url'])->toBeNull();
});

it('falls back to the demo news only in the showcase environments, never linked', function (): void {
    app()->detectEnvironment(fn (): string => 'demo');

    $payload = app(NewsSocialPresenter::class)->present(
        engagementSection(PublicPageKey::Home, SectionType::NewsSocial),
        new SectionContext(PublicPageKey::Home, Locale::Fr),
    );

    expect($payload->source)->toBe(SectionSource::Showcase)
        ->and($payload->data['news'])->toHaveCount(3)
        ->and(collect($payload->data['news'])->pluck('url')->filter()->all())->toBe([])
        ->and($payload->data['news'][0]['title'])->toBeString()
        ->and($payload->data['news'][0]['image']['src'] ?? $payload->data['news'][0]['image']['webp_srcset'] ?? null)->not->toBeNull()
        ->and($payload->data['news'][0]['published_at'] >= $payload->data['news'][1]['published_at'])->toBeTrue();
});

it('is empty in production without module news, but keeps the newsletter and social blocks', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $payload = app(NewsSocialPresenter::class)->present(
        engagementSection(PublicPageKey::Home, SectionType::NewsSocial),
        new SectionContext(PublicPageKey::Home, Locale::Ar),
    );

    expect($payload->source)->toBe(SectionSource::Empty)
        ->and($payload->data['news'])->toBe([])
        ->and($payload->data['newsletter_heading'])->toBe('النشرة الإخبارية')
        ->and($payload->data['newsletter_pending_days'])->toBe((int) config('asr.privacy.newsletter_pending_days'));
});

it('respects the news limit option', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    $section = engagementSection(PublicPageKey::Home, SectionType::NewsSocial);
    $section->forceFill(['options' => ['news_limit' => 1, 'show_latest_video' => true]])->save();

    $payload = app(NewsSocialPresenter::class)->present($section, new SectionContext(PublicPageKey::Home, Locale::Ar));

    expect($payload->data['news'])->toHaveCount(1);
});

it('shows the latest video only from a YouTube URL and only when switched on', function (): void {
    $section = engagementSection(PublicPageKey::Home, SectionType::NewsSocial);
    $context = new SectionContext(PublicPageKey::Home, Locale::Ar);

    expect(app(NewsSocialPresenter::class)->present($section, $context)->data['video'])->toBeNull();

    engagementCompanyProfile(['featured_video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

    expect(app(NewsSocialPresenter::class)->present($section, $context)->data['video'])
        ->toBe(['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'id' => 'dQw4w9WgXcQ']);

    $section->forceFill(['options' => ['news_limit' => 3, 'show_latest_video' => false]])->save();

    expect(app(NewsSocialPresenter::class)->present($section->fresh(), $context)->data['video'])->toBeNull();

    engagementCompanyProfile(['featured_video_url' => 'https://evil.example.com/watch?v=dQw4w9WgXcQ']);
    $section->forceFill(['options' => ['show_latest_video' => true]])->save();

    expect(app(NewsSocialPresenter::class)->present($section->fresh(), $context)->data['video'])->toBeNull();
});

it('keeps only filled and safe social links', function (): void {
    engagementGeneralSettings(['social_links' => [
        'email' => 'hello@example.com',
        'facebook' => 'javascript:alert(1)',
        'youtube' => 'https://www.youtube.com/@example',
        'x' => '[TO FILL: X account]',
        'instagram' => '',
        'tiktok' => null,
    ]]);

    $payload = app(NewsSocialPresenter::class)->present(
        engagementSection(PublicPageKey::Home, SectionType::NewsSocial),
        new SectionContext(PublicPageKey::Home, Locale::Ar),
    );

    expect($payload->data['social'])->toBe([
        ['network' => 'email', 'url' => 'mailto:hello@example.com'],
        ['network' => 'youtube', 'url' => 'https://www.youtube.com/@example'],
    ]);
});

it('builds the contact details with the map link from the office coordinates', function (): void {
    engagementGeneralSettings([
        'contact_email' => 'contact@example.com',
        'contact_phone' => '029 00 00 00',
    ]);
    engagementCompanyProfile(['contact_map_latitude' => 32.4909, 'contact_map_longitude' => 3.6735, 'contact_press_email' => 'press@example.com']);

    $payload = app(ContactDetailsPresenter::class)->present(
        engagementSection(PublicPageKey::Contact, SectionType::ContactDetails),
        new SectionContext(PublicPageKey::Contact, Locale::Fr),
    );

    expect($payload->source)->toBe(SectionSource::Static)
        ->and($payload->data['press'])->toBeFalse()
        ->and($payload->data['email'])->toBe('contact@example.com')
        ->and($payload->data['phone'])->toBe('029 00 00 00')
        ->and($payload->data['map_url'])->toBe('https://www.openstreetmap.org/?mlat=32.4909&mlon=3.6735#map=17/32.4909/3.6735')
        ->and($payload->data['map_image'])->toBeArray()
        ->and($payload->data['map_heading'])->toBe('Où nous trouver')
        ->and($payload->data['social_heading'])->toBe('Suivez-nous aussi');
});

it('shows the press e-mail address without the map on the media kit', function (): void {
    engagementGeneralSettings(['contact_email' => 'contact@example.com']);
    engagementCompanyProfile(['contact_map_latitude' => 32.4909, 'contact_map_longitude' => 3.6735, 'contact_press_email' => 'press@example.com']);

    $payload = app(ContactDetailsPresenter::class)->present(
        engagementSection(PublicPageKey::MediaKit, SectionType::ContactDetails),
        new SectionContext(PublicPageKey::MediaKit, Locale::En),
    );

    expect($payload->data['press'])->toBeTrue()
        ->and($payload->data['email'])->toBe('press@example.com')
        ->and($payload->data['map_url'])->toBeNull()
        ->and($payload->data['map_image'])->toBeNull()
        ->and($payload->data['address'])->toBeNull();
});

it('strips placeholders from the contact details in production and is empty when nothing is filled', function (): void {
    config(['asr.public_site.placeholder_environments' => []]);
    engagementGeneralSettings([
        'contact_email' => null,
        'contact_phone' => null,
        'address' => ['ar' => '[TO FILL: العنوان]', 'fr' => '[TO FILL: adresse]'],
        'social_links' => [],
    ]);

    $payload = app(ContactDetailsPresenter::class)->present(
        engagementSection(PublicPageKey::Contact, SectionType::ContactDetails),
        new SectionContext(PublicPageKey::Contact, Locale::Ar),
    );

    expect($payload->source)->toBe(SectionSource::Empty)
        ->and(json_encode($payload->data, JSON_UNESCAPED_UNICODE))->not->toContain('[TO FILL');
});

it('offers the chosen contact topics, or all of them', function (): void {
    $section = engagementSection(PublicPageKey::Contact, SectionType::ContactForm);
    $context = new SectionContext(PublicPageKey::Contact, Locale::Ar);

    expect(app(ContactFormPresenter::class)->present($section, $context)->data)->toBe([
        'categories' => ContactCategory::values(),
        'message_min' => 10,
        'message_max' => 5000,
    ]);

    $section->forceFill(['options' => ['categories' => ['press', 'unknown', 'student']]])->save();

    expect(app(ContactFormPresenter::class)->present($section->fresh(), $context)->data['categories'])->toBe(['student', 'press']);
});

it('uses the newsletter placement option, else the page key', function (): void {
    $section = PageSection::factory()->forType(SectionType::NewsletterSignup)->create([
        'public_page_id' => PublicPage::for(PublicPageKey::About)->id,
        'anchor' => 'newsletter-signup',
        'options' => ['source' => 'Not Valid!'],
    ]);
    $context = new SectionContext(PublicPageKey::About, Locale::Ar);

    expect(app(NewsletterSignupPresenter::class)->present($section, $context)->data['source'])->toBe('about');

    $section->forceFill(['options' => ['source' => 'about_footer']])->save();

    expect(app(NewsletterSignupPresenter::class)->present($section->fresh(), $context)->data)
        ->toBe(['source' => 'about_footer', 'pending_days' => (int) config('asr.privacy.newsletter_pending_days')]);
});

it('renders the contact page with the engagement sections', function (): void {
    $this->get('/en/contact')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/Page', false)
            ->where('sections', fn ($sections): bool => collect($sections)->pluck('type')->contains('contact_form')));
});
