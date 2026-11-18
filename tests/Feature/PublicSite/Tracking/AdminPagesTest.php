<?php

use App\Enums\ConversionEventType;
use App\Enums\HeroExperimentMode;
use App\Enums\Role;
use App\Filament\Admin\Pages\ConversionFunnel;
use App\Filament\Admin\Pages\Settings\ManagePublicSiteSettings;
use App\Models\ConversionEvent;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Settings\PublicSiteSettings;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * The conversion funnel report (contract §7.5) and the public site settings page (§9.2): access per role, numbers on a
 * seeded scenario, division by zero, the A/B attribution, settings validation and saving.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function conversion(ConversionEventType $type, array $attributes = []): ConversionEvent
{
    return ConversionEvent::factory()->create(['event' => $type, ...$attributes]);
}

it('opens the funnel report and the settings page for the national admin only among administrators', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $this->get(ConversionFunnel::getUrl())->assertOk()->assertSee(__('analytics.funnel.title'));
    $this->get(ManagePublicSiteSettings::getUrl())->assertOk()->assertSee(__('analytics.settings.title'));
});

it('lets the media cell read the funnel report but not the settings page', function (): void {
    $this->actingAs(createUser(Role::MediaCell));

    $this->get(ConversionFunnel::getUrl())->assertOk();
    $this->get(ManagePublicSiteSettings::getUrl())->assertForbidden();
});

it('refuses both pages to institution admins, partners, teachers and students', function (Role $role): void {
    $user = createUser($role);

    if ($role === Role::InstitutionAdmin) {
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    }

    $this->actingAs($user);

    expect(ConversionFunnel::canAccess())->toBeFalse()
        ->and(ManagePublicSiteSettings::canAccess())->toBeFalse();
})->with([Role::InstitutionAdmin, Role::Partner, Role::Teacher, Role::Student]);

it('counts the funnels of a seeded scenario', function (): void {
    $today = CarbonImmutable::today();

    foreach (range(1, 10) as $i) {
        conversion(ConversionEventType::PageView, ['page' => $i <= 4 ? 'app' : 'home', 'referrer_host' => $i <= 3 ? 'facebook.com' : null, 'utm_source' => $i === 1 ? 'newsletter' : null]);
    }

    foreach (range(1, 4) as $i) {
        conversion(ConversionEventType::CtaJoin, ['variant' => $i <= 3 ? 'a' : 'b']);
    }

    conversion(ConversionEventType::ApkDownload, ['page' => 'app']);
    conversion(ConversionEventType::ApkDownload, ['page' => 'app']);
    conversion(ConversionEventType::CtaBecomePartner);
    conversion(ConversionEventType::CtaNewsletter);
    conversion(ConversionEventType::NewsletterSubscribed);
    conversion(ConversionEventType::ContactSubmitted);
    conversion(ConversionEventType::PageView, ['created_at' => $today->subDays(90)]);

    User::factory()->student()->create();
    User::factory()->student()->create(['onboarded_at' => null]);
    PartnerApplication::factory()->create();

    $report = ConversionFunnel::report($today->subDays(29)->startOfDay(), $today->endOfDay());

    expect(collect($report['join'])->pluck('value', 'key')->all())->toBe(['page_views' => 10, 'cta_join' => 4, 'sign_ups' => 2, 'activated' => 1])
        ->and($report['join'][1]['rate'])->toBe(40.0)
        ->and($report['join'][3]['rate'])->toBe(50.0)
        ->and(collect($report['app'])->pluck('value', 'key')->all())->toBe(['app_page_views' => 4, 'apk_downloads' => 2, 'app_logins' => null])
        ->and($report['app'][1]['rate'])->toBe(50.0)
        ->and(collect($report['partners'])->pluck('value', 'key')->all())->toBe(['cta_become_partner' => 1, 'partner_applications' => 1])
        ->and(collect($report['newsletter'])->pluck('value', 'key')->all())->toBe(['cta_newsletter' => 1, 'newsletter_subscribed' => 1, 'newsletter_confirmed' => 0])
        ->and($report['contact'])->toBe(1)
        ->and($report['referrers'])->toBe([['label' => 'facebook.com', 'value' => 3]])
        ->and($report['utm_sources'])->toBe([['label' => 'newsletter', 'value' => 1]]);
});

it('guards every rate against division by zero', function (): void {
    $report = ConversionFunnel::report(CarbonImmutable::today()->startOfDay(), CarbonImmutable::today()->endOfDay());

    expect(collect($report['join'])->pluck('rate')->all())->toBe([null, null, null, null])
        ->and($report['ab']['a']['ctr'])->toBeNull()
        ->and(ConversionFunnel::rate(3, 0))->toBeNull()
        ->and(ConversionFunnel::rate(1, 3))->toBe(33.3);
});

it('attributes consented sign-ups to variants', function (): void {
    $visitor = '7d1c3f1e-7a43-4d55-9a3b-1f2e3d4c5b6a';

    conversion(ConversionEventType::HeroImpression, ['variant' => 'a', 'visitor_id' => $visitor, 'created_at' => now()->subHours(3)]);
    conversion(ConversionEventType::HeroImpression, ['variant' => 'b', 'visitor_id' => $visitor, 'created_at' => now()->subHours(2)]);
    conversion(ConversionEventType::HeroImpression, ['variant' => 'a']);
    conversion(ConversionEventType::CtaJoin, ['variant' => 'b']);
    conversion(ConversionEventType::SignUp, ['variant' => null, 'visitor_id' => $visitor, 'created_at' => now()->subHour()]);
    conversion(ConversionEventType::SignUp, ['variant' => 'a', 'visitor_id' => null]);
    conversion(ConversionEventType::SignUp, ['variant' => null, 'visitor_id' => null]);

    $report = ConversionFunnel::report(CarbonImmutable::today()->subDay(), CarbonImmutable::today()->endOfDay());

    expect($report['ab'])->toBe([
        'a' => ['impressions' => 2, 'joins' => 0, 'ctr' => 0.0, 'sign_ups' => 1],
        'b' => ['impressions' => 1, 'joins' => 1, 'ctr' => 100.0, 'sign_ups' => 1],
    ]);
});

it('renders the report for a chosen range', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    conversion(ConversionEventType::ContactSubmitted, ['created_at' => now()->subDays(40)]);

    Livewire::test(ConversionFunnel::class)
        ->assertSet('until', CarbonImmutable::today()->toDateString())
        ->assertSee(__('analytics.funnel.steps.page_views'))
        ->assertSee(__('analytics.funnel.ab.heading'))
        ->set('from', CarbonImmutable::today()->subDays(60)->toDateString())
        ->assertSeeHtml('data-contact-count>1<');
});

it('saves the public site settings', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManagePublicSiteSettings::class)
        ->fillForm([
            'default_meta_description' => ['ar' => 'وصف جديد للموقع', 'fr' => ' Nouvelle description ', 'en' => ''],
            'indexable' => false,
            'analytics_enabled' => false,
            'hero_experiment_mode' => HeroExperimentMode::Split->value,
            'hero_active_variant' => 'b',
            'play_store_url' => 'https://play.google.com/store/apps/details?id=dz.asr.app',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(PublicSiteSettings::class)->refresh();

    expect($settings->default_meta_description)->toEqual(['ar' => 'وصف جديد للموقع', 'fr' => 'Nouvelle description', 'en' => null])
        ->and($settings->indexable)->toBeFalse()
        ->and($settings->analytics_enabled)->toBeFalse()
        ->and($settings->hero_experiment_mode)->toBe('split')
        ->and($settings->hero_active_variant)->toBe('b')
        ->and($settings->play_store_url)->toBe('https://play.google.com/store/apps/details?id=dz.asr.app');
});

it('refuses a Play Store link on another host and requires the Arabic description', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManagePublicSiteSettings::class)
        ->fillForm([
            'play_store_url' => 'https://evil.example/store',
            'default_meta_description' => ['ar' => '', 'fr' => 'x', 'en' => 'x'],
        ])
        ->call('save')
        ->assertHasFormErrors(['play_store_url', 'default_meta_description.ar']);

    Livewire::test(ManagePublicSiteSettings::class)
        ->fillForm(['play_store_url' => 'javascript:alert(1)'])
        ->call('save')
        ->assertHasFormErrors(['play_store_url']);

    expect(ManagePublicSiteSettings::isPlayStoreUrl('https://play.google.com/store/apps/details?id=x'))->toBeTrue()
        ->and(ManagePublicSiteSettings::isPlayStoreUrl('https://user@play.google.com/x'))->toBeFalse()
        ->and(ManagePublicSiteSettings::isPlayStoreUrl('https://play.google.com.evil.test/x'))->toBeFalse();
});
