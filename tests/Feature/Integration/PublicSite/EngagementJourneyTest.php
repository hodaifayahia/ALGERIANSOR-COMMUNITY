<?php

use App\Enums\Locale;
use App\Enums\NewsletterSubscriptionStatus;
use App\Enums\PublicPageKey;
use App\Filament\Admin\Resources\AppReleases\Pages\CreateAppRelease;
use App\Filament\Admin\Resources\AppReleases\Pages\ListAppReleases;
use App\Filament\Admin\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Admin\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ListPartnerApplications;
use App\Models\AppRelease;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\PublicSite\NewContactMessage;
use App\Notifications\PublicSite\NewsletterConfirmation;
use App\Support\PublicSite\LocalizedUrl;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Tests\Feature\Integration\PublicSite\Support\PublicSiteJourney;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * Phase 3 engagement journeys end to end (contract §13.1 Integrator): newsletter double opt-in to unsubscription (T5),
 * contact message to the admin inbox (T5), the embedded Phase 2 partner form on /for-partners (T5 + Phase 2), and an
 * APK release from upload to a counted download (T4).
 */

beforeEach(function (): void {
    Sleep::fake();
    Filament::setCurrentPanel('admin');
    PublicSiteJourney::seedSite();
});

it('takes a newsletter subscription from the form to the confirmation and the unsubscription', function (): void {
    Notification::fake();

    $this->get('/fr')->assertOk();
    $this->from('/fr')
        ->post('/newsletter', PublicSiteJourney::newsletterPayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/fr');

    $subscriber = NewsletterSubscriber::query()->sole();
    expect($subscriber->status)->toBe(NewsletterSubscriptionStatus::Pending);

    // The confirmation e-mail is sent to the address only, with a signed link.
    $confirmationUrl = null;
    Notification::assertSentOnDemand(NewsletterConfirmation::class, function (NewsletterConfirmation $notification, array $channels, AnonymousNotifiable $notifiable) use (&$confirmationUrl): bool {
        $confirmationUrl = $notification->toMail($notifiable)->actionUrl;

        return $notifiable->routes['mail'] === 'abonne.test@example.com';
    });

    $this->get((string) $confirmationUrl)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/NewsletterStatus', false)
            ->where('status', 'confirmed')
            ->where('app.locale', 'fr'));

    expect($subscriber->fresh()?->status)->toBe(NewsletterSubscriptionStatus::Confirmed);

    // Only national administrators see the confirmed address in the admin list.
    asAdmin();
    Livewire::test(ListNewsletterSubscribers::class)->assertCanSeeTableRecords([$subscriber->fresh()]);
    auth()->guard('web')->logout();

    $unsubscribeUrl = $subscriber->fresh()?->unsubscribeUrl();

    $this->get((string) $unsubscribeUrl)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'unsubscribe'));
    $this->post((string) $unsubscribeUrl)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'unsubscribed'));

    expect(NewsletterSubscriber::query()->count())->toBe(0);

    // Opening the link again is harmless: the address is already gone.
    $this->get((string) $unsubscribeUrl)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'unsubscribed'));
});

it('takes a contact message from the public form to the admin inbox', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->get('/contact')->assertOk();
    $this->from('/contact')
        ->post('/contact', PublicSiteJourney::contactPayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/contact')
        ->assertSessionHas('success', __('engagement.contact.success'));

    $message = ContactMessage::query()->sole();

    expect($admin->notifications()->where('type', NewContactMessage::class)->count())->toBe(1);

    $this->actingAs($admin);
    Livewire::test(ListContactMessages::class)->assertCanSeeTableRecords([$message]);
});

it('takes a partner application from /fr/for-partners#apply back to the page and into the admin list', function (): void {
    $target = LocalizedUrl::page(PublicPageKey::ForPartners, Locale::Fr);

    $section = PublicSiteJourney::section($this->get('/fr/for-partners')->assertOk(), 'partner_application_form');

    expect($section['anchor'] ?? null)->toBe('apply')
        ->and($section['data']['redirect_to'] ?? null)->toBe($target);

    $this->from($target)
        ->post(route('partners.apply.store'), PartnerApplicationPayload::valid(['redirect_to' => $target]))
        ->assertSessionHasNoErrors()
        ->assertRedirect($target)
        ->assertSessionHas('success', __('become-partner.flash.submitted'));

    $application = PartnerApplication::query()->sole();

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Livewire::test(ListPartnerApplications::class)->assertCanSeeTableRecords([$application]);
});

it('takes an APK from the upload to the /app page and a counted download', function (): void {
    PagesFixtures::fakeDisks();
    asAdmin();

    expect(PublicSiteJourney::section($this->get('/app')->assertOk(), 'app_download')['data']['status'] ?? null)->toBe('prerelease');

    $bytes = PagesFixtures::zip();

    Livewire::test(CreateAppRelease::class)
        ->fillForm([
            'version_name' => '1.0.0',
            'version_code' => 100,
            'min_android' => '8.0',
            'apk' => [UploadedFile::fake()->createWithContent('asr.apk', $bytes)],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $release = AppRelease::query()->sole();

    Livewire::test(ListAppReleases::class)->callAction(TestAction::make('publish')->table($release));

    auth()->guard('web')->logout();

    $download = PublicSiteJourney::section($this->get('/app')->assertOk(), 'app_download')['data'] ?? [];

    expect($download['status'])->toBe('available')
        ->and($download['release']['version'])->toBe('1.0.0')
        ->and($download['release']['size_bytes'])->toBe(strlen($bytes))
        ->and($download['release']['sha256'])->toBe(hash('sha256', $bytes))
        ->and($download['release']['download_url'])->toBe(route('app.download'))
        ->and($download['qr_code'])->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr((string) $download['qr_code'], strlen('data:image/svg+xml;base64,'))))->toContain('<path');

    $this->get(route('app.download'))->assertOk()->assertDownload('asr-1.0.0.apk');

    expect($release->fresh()?->download_count)->toBe(1);
});
