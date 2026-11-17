<?php

use App\Enums\AppReleaseStatus;
use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Enums\SectionType;
use App\Enums\TestimonialStatus;
use App\Models\AppRelease;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/*
 * Business rules of the Phase 3 policies (contract §9.6). They bind administrators too (no Gate::before bypass).
 */

beforeEach(function (): void {
    $this->admin = createUser(Role::Admin);
});

function adminCan(User $admin, string $ability, mixed $arguments = []): bool
{
    return Gate::forUser($admin)->allows($ability, $arguments);
}

test('pages are never created or deleted, even by an administrator', function (): void {
    $page = PublicPage::factory()->forKey(PublicPageKey::Home)->create();

    expect(adminCan($this->admin, 'create', PublicPage::class))->toBeFalse()
        ->and(adminCan($this->admin, 'delete', $page))->toBeFalse()
        ->and(adminCan($this->admin, 'deleteAny', PublicPage::class))->toBeFalse()
        ->and(adminCan($this->admin, 'update', $page))->toBeTrue();
});

test('the pinned hero cannot be deleted nor hidden', function (): void {
    $page = PublicPage::factory()->forKey(PublicPageKey::Home)->create();
    $hero = PageSection::factory()->for($page, 'page')->forType(SectionType::Hero)->create();
    $faq = PageSection::factory()->for($page, 'page')->forType(SectionType::Faq)->create();

    expect(adminCan($this->admin, 'delete', $hero))->toBeFalse()
        ->and(adminCan($this->admin, 'toggleVisibility', $hero))->toBeFalse()
        ->and(adminCan($this->admin, 'update', $hero))->toBeTrue()
        ->and(adminCan($this->admin, 'delete', $faq))->toBeTrue()
        ->and(adminCan($this->admin, 'toggleVisibility', $faq))->toBeTrue()
        ->and(adminCan($this->admin, 'deleteAny', PageSection::class))->toBeFalse();
});

test('a non-repeatable type appears at most once per page, and only on its allowed pages', function (): void {
    $home = PublicPage::factory()->forKey(PublicPageKey::Home)->create();
    $about = PublicPage::factory()->forKey(PublicPageKey::About)->create();
    PageSection::factory()->for($home, 'page')->forType(SectionType::Faq)->create();
    PageSection::factory()->for($home, 'page')->forType(SectionType::RichText)->create();

    expect(adminCan($this->admin, 'createOfType', [PageSection::class, $home, SectionType::Faq]))->toBeFalse()
        ->and(adminCan($this->admin, 'createOfType', [PageSection::class, $about, SectionType::Faq]))->toBeTrue()
        ->and(adminCan($this->admin, 'createOfType', [PageSection::class, $home, SectionType::RichText]))->toBeTrue()
        ->and(adminCan($this->admin, 'createOfType', [PageSection::class, $about, SectionType::Hero]))->toBeFalse()
        ->and(adminCan($this->admin, 'createOfType', [PageSection::class, $home, SectionType::PartnerApplicationForm]))->toBeFalse();
});

test('a testimonial is approved only with recorded consent, from pending or rejected, and not in the trash', function (): void {
    $withoutConsent = Testimonial::factory()->pending()->create();
    $pending = Testimonial::factory()->withConsent()->pending()->create();
    $rejected = Testimonial::factory()->withConsent()->rejected()->create();
    $approved = Testimonial::factory()->approved()->create();
    $archived = Testimonial::factory()->withConsent()->create(['status' => TestimonialStatus::Archived]);
    $trashed = Testimonial::factory()->withConsent()->create();
    $trashed->delete();

    expect(adminCan($this->admin, 'approve', $withoutConsent))->toBeFalse()
        ->and(adminCan($this->admin, 'approve', $pending))->toBeTrue()
        ->and(adminCan($this->admin, 'approve', $rejected))->toBeTrue()
        ->and(adminCan($this->admin, 'approve', $approved))->toBeFalse()
        ->and(adminCan($this->admin, 'approve', $archived))->toBeFalse()
        ->and(adminCan($this->admin, 'approve', $trashed))->toBeFalse()
        ->and(adminCan($this->admin, 'reject', $pending))->toBeTrue()
        ->and(adminCan($this->admin, 'reject', $approved))->toBeFalse()
        ->and(adminCan($this->admin, 'reject', $withoutConsent))->toBeTrue();
});

test('only draft releases are deleted, and publishing needs an APK', function (): void {
    Storage::fake('local');

    $draftWithoutApk = AppRelease::factory()->create();
    $draft = AppRelease::factory()->withApk()->create();
    $published = AppRelease::factory()->published()->withApk()->create();
    $withdrawn = AppRelease::factory()->withdrawn()->withApk()->create();

    expect(adminCan($this->admin, 'delete', $draftWithoutApk))->toBeTrue()
        ->and(adminCan($this->admin, 'delete', $published))->toBeFalse()
        ->and(adminCan($this->admin, 'delete', $withdrawn))->toBeFalse()
        ->and(adminCan($this->admin, 'deleteAny', AppRelease::class))->toBeFalse()
        ->and(adminCan($this->admin, 'publish', $draftWithoutApk))->toBeFalse()
        ->and(adminCan($this->admin, 'publish', $draft))->toBeTrue()
        ->and(adminCan($this->admin, 'publish', $withdrawn))->toBeTrue()
        ->and(adminCan($this->admin, 'publish', $published))->toBeFalse()
        ->and(adminCan($this->admin, 'withdraw', $published))->toBeTrue()
        ->and(adminCan($this->admin, 'withdraw', $draft))->toBeFalse()
        ->and($published->status)->toBe(AppReleaseStatus::Published);
});

test('contact messages and subscribers come from the public forms only and subscribers are never edited', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create();
    $message = ContactMessage::factory()->create();

    expect(adminCan($this->admin, 'create', ContactMessage::class))->toBeFalse()
        ->and(adminCan($this->admin, 'create', NewsletterSubscriber::class))->toBeFalse()
        ->and(adminCan($this->admin, 'update', $subscriber))->toBeFalse()
        ->and(adminCan($this->admin, 'update', $message))->toBeTrue()
        ->and(adminCan($this->admin, 'export', NewsletterSubscriber::class))->toBeTrue();
});
