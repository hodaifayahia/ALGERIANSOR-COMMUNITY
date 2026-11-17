<?php

use App\Enums\AppReleaseStatus;
use App\Enums\ContactMessageStatus;
use App\Enums\ConversionEventType;
use App\Enums\FaqCategory;
use App\Enums\Locale;
use App\Enums\MediaMentionKind;
use App\Enums\NewsletterSubscriptionStatus;
use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Enums\SectionEmptyBehaviour;
use App\Enums\SectionType;
use App\Enums\TeamGroup;
use App\Enums\TestimonialAudience;
use App\Enums\TestimonialStatus;
use App\Models\AppRelease;
use App\Models\ContactMessage;
use App\Models\Contracts\PlatformLevel;
use App\Models\ConversionEvent;
use App\Models\FaqItem;
use App\Models\MediaMention;
use App\Models\NewsletterSubscriber;
use App\Models\Organization;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Seo\OgImageRenderer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

/*
 * Phase 3 models (contract §2.3): platform-level marker, uuid route keys, casts, translations, relations, scopes,
 * factories and the public image rule (§2.2).
 */

dataset('phase 3 models', [
    PublicPage::class,
    PageSection::class,
    SiteImage::class,
    FaqItem::class,
    Testimonial::class,
    TeamMember::class,
    MediaMention::class,
    AppRelease::class,
    ContactMessage::class,
    NewsletterSubscriber::class,
    ConversionEvent::class,
]);

test('every Phase 3 model is platform-level and has a working factory', function (string $model): void {
    /** @var class-string<Model> $model */
    $record = $model::factory()->create();

    expect($record)->toBeInstanceOf(PlatformLevel::class)
        ->and($record->exists)->toBeTrue();

    if ($model !== ConversionEvent::class) {
        expect($record->getRouteKeyName())->toBe('uuid')
            ->and(Str::isUuid((string) $record->getAttribute('uuid')))->toBeTrue()
            ->and($record->getRouteKey())->toBe($record->getAttribute('uuid'));
    }
})->with('phase 3 models');

test('public pages hold translated meta, ordered sections and are found by key', function (): void {
    $page = PublicPage::factory()->forKey(PublicPageKey::About)->create([
        'meta_title' => ['ar' => 'من نحن', 'fr' => 'À propos', 'en' => 'About'],
    ]);
    $second = PageSection::factory()->for($page, 'page')->create(['sort_order' => 2]);
    $hidden = PageSection::factory()->for($page, 'page')->hidden()->create(['sort_order' => 3]);
    $first = PageSection::factory()->for($page, 'page')->forType(SectionType::PageHero)->create(['sort_order' => 1]);

    app()->setLocale('fr');

    expect(PublicPage::for(PublicPageKey::About)->is($page))->toBeTrue()
        ->and($page->key)->toBe(PublicPageKey::About)
        ->and($page->meta_title)->toBe('À propos')
        ->and($page->getTranslation('meta_title', 'ar'))->toBe('من نحن')
        ->and($page->is_indexable)->toBeTrue()
        ->and($page->sections()->pluck('id')->all())->toBe([$first->id, $second->id, $hidden->id])
        ->and($page->visibleSections()->pluck('id')->all())->toBe([$first->id, $second->id])
        ->and(fn () => PublicPage::for(PublicPageKey::Contact))->toThrow(ModelNotFoundException::class);
});

test('page sections cast their type, content, options and empty behaviour', function (): void {
    $section = PageSection::factory()->forType(SectionType::Faq)->create([
        'content' => ['eyebrow' => ['ar' => 'أسئلة', 'fr' => 'Questions', 'en' => 'Questions'], 'items' => [['key' => 'a']]],
        'options' => ['categories' => ['general'], 'show_more_link' => true],
        'heading' => ['ar' => 'الأسئلة الشائعة', 'fr' => 'Questions fréquentes', 'en' => 'FAQ'],
    ]);

    $section->refresh();

    expect($section->type)->toBe(SectionType::Faq)
        ->and($section->anchor)->toBe('faq')
        ->and($section->empty_behaviour)->toBe(SectionEmptyBehaviour::Hide)
        ->and($section->is_visible)->toBeTrue()
        ->and($section->contentValue('eyebrow.fr'))->toBe('Questions')
        ->and($section->contentValue('items.0.key'))->toBe('a')
        ->and($section->contentValue('missing', 'default'))->toBe('default')
        ->and($section->option('categories'))->toBe(['general'])
        ->and($section->option('limit', 6))->toBe(6)
        ->and($section->getTranslation('heading', 'en'))->toBe('FAQ')
        ->and($section->page)->toBeInstanceOf(PublicPage::class)
        ->and(PageSection::query()->visible()->ordered()->pluck('id')->all())->toContain($section->id);
});

test('repeatable sections get unique anchors and pinned sections sort first', function (): void {
    $page = PublicPage::factory()->forKey(PublicPageKey::Impact)->create();
    $one = PageSection::factory()->for($page, 'page')->forType(SectionType::RichText)->create();
    $two = PageSection::factory()->for($page, 'page')->forType(SectionType::RichText)->create();
    $hero = PageSection::factory()->forType(SectionType::Hero)->create();

    expect($one->anchor)->not->toBe($two->anchor)
        ->and($hero->sort_order)->toBe(0)
        ->and($hero->empty_behaviour)->toBe(SectionEmptyBehaviour::Hide);
});

test('site images are found by key and FAQ items are ordered by category, then position', function (): void {
    $image = SiteImage::factory()->forKey('test.hero')->create();
    $privacy = FaqItem::factory()->category(FaqCategory::Privacy)->create(['sort_order' => 1]);
    $generalSecond = FaqItem::factory()->category(FaqCategory::General)->create(['sort_order' => 2]);
    $generalFirst = FaqItem::factory()->category(FaqCategory::General)->create(['sort_order' => 1]);
    $students = FaqItem::factory()->category(FaqCategory::Students)->create(['sort_order' => 1]);
    $unpublished = FaqItem::factory()->category(FaqCategory::General)->unpublished()->create(['sort_order' => 0]);

    expect(SiteImage::forKey('test.hero')?->is($image))->toBeTrue()
        ->and(SiteImage::forKey('missing.key'))->toBeNull()
        ->and(FaqItem::query()->published()->ordered()->pluck('id')->all())->toBe([$generalFirst->id, $generalSecond->id, $students->id, $privacy->id])
        ->and($unpublished->is_published)->toBeFalse()
        ->and($privacy->category)->toBe(FaqCategory::Privacy);
});

test('testimonials expose consent, approval and audience rules', function (): void {
    $organization = Organization::factory()->create();
    $member = createUser(Role::Student);
    $approved = Testimonial::factory()->approved()->audience(TestimonialAudience::Teacher)->create([
        'organization_id' => $organization->id,
        'user_id' => $member->id,
    ]);
    $pending = Testimonial::factory()->create();
    $approvedWithoutConsent = Testimonial::factory()->create(['status' => TestimonialStatus::Approved]);
    $rejected = Testimonial::factory()->rejected()->create();

    expect($approved->status)->toBe(TestimonialStatus::Approved)
        ->and($approved->hasConsent())->toBeTrue()
        ->and($approved->canShowPhoto())->toBeTrue()
        ->and($approved->organization?->is($organization))->toBeTrue()
        ->and($approved->user?->is($member))->toBeTrue()
        ->and($pending->hasConsent())->toBeFalse()
        ->and($pending->canShowPhoto())->toBeFalse()
        ->and($rejected->rejection_reason)->not->toBeNull()
        ->and(Testimonial::query()->approved()->pluck('id')->all())->toBe([$approved->id])
        ->and(Testimonial::query()->forAudience(TestimonialAudience::Teacher)->pluck('id')->all())->toBe([$approved->id])
        ->and(Testimonial::query()->forAudience([TestimonialAudience::Student, TestimonialAudience::Alumni])->count())->toBe(3)
        ->and(Testimonial::query()->forAudience(null)->count())->toBe(4)
        ->and($approvedWithoutConsent->toArray())->not->toHaveKey('consent_note');

    $withConsentNoPhoto = Testimonial::factory()->withConsent()->create(['consent_photo' => false]);

    expect($withConsentNoPhoto->canShowPhoto())->toBeFalse();

    $approved->delete();

    expect($approved->trashed())->toBeTrue()
        ->and(Testimonial::query()->approved()->count())->toBe(0);
});

test('team members are grouped by team, then position, and show a photo only with consent', function (): void {
    $university = TeamMember::factory()->published()->group(TeamGroup::University)->create(['sort_order' => 1]);
    $communitySecond = TeamMember::factory()->published()->create(['sort_order' => 2]);
    $communityFirst = TeamMember::factory()->published()->withPhotoConsent()->create(['sort_order' => 1]);
    TeamMember::factory()->create();

    expect(TeamMember::query()->published()->ordered()->pluck('id')->all())->toBe([$communityFirst->id, $communitySecond->id, $university->id])
        ->and($communityFirst->canShowPhoto())->toBeTrue()
        ->and($communitySecond->canShowPhoto())->toBeFalse()
        ->and($university->group)->toBe(TeamGroup::University);
});

test('media mentions are listed newest first with undated ones last', function (): void {
    $old = MediaMention::factory()->create(['published_on' => '2026-01-10']);
    $undated = MediaMention::factory()->kind(MediaMentionKind::Radio)->create(['published_on' => null]);
    $recent = MediaMention::factory()->create(['published_on' => '2026-10-01']);
    MediaMention::factory()->unpublished()->create();

    expect(MediaMention::query()->published()->latestFirst()->pluck('id')->all())->toBe([$recent->id, $old->id, $undated->id])
        ->and($recent->language)->toBe(Locale::Fr)
        ->and($recent->published_on?->toDateString())->toBe('2026-10-01')
        ->and($undated->kind)->toBe(MediaMentionKind::Radio);
});

test('the current app release is the published one with an APK and the highest version code', function (): void {
    Storage::fake('local');

    expect(AppRelease::current())->toBeNull();

    AppRelease::factory()->published()->create(['version_code' => 900]);
    AppRelease::factory()->withApk()->create(['version_code' => 800]);
    $older = AppRelease::factory()->published()->withApk()->create(['version_code' => 100, 'version_name' => '1.0.0']);
    $current = AppRelease::factory()->published()->withApk()->create(['version_code' => 200, 'version_name' => '1.1.0']);
    AppRelease::factory()->withdrawn()->withApk()->create(['version_code' => 300]);

    $current->refresh();
    app()->setLocale('fr');
    $public = $current->toPublicArray();

    expect(AppRelease::current()?->is($current))->toBeTrue()
        ->and($older->hasApk())->toBeTrue()
        ->and($current->status)->toBe(AppReleaseStatus::Published)
        ->and($public)->toHaveKeys(['version', 'version_code', 'size_bytes', 'sha256', 'released_at', 'min_android', 'download_url', 'changelog'])
        ->and($public['version'])->toBe('1.1.0')
        ->and($public['version_code'])->toBe(200)
        ->and($public['size_bytes'])->toBeGreaterThan(0)
        ->and($public['sha256'])->toMatch('/^[0-9a-f]{64}$/')
        ->and($public['released_at'])->toBe($current->published_at?->toIso8601String())
        ->and($public['min_android'])->toBe('8.0')
        ->and($public['download_url'])->toBe(route('app.download'))
        ->and($public['changelog'])->toBe('Améliorations et corrections.');

    $media = $current->getFirstMedia(AppRelease::APK_COLLECTION);

    expect($media?->disk)->toBe('local');
    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
});

test('contact messages are open while new or in progress and keep the handling state', function (): void {
    $assignee = createUser(Role::Admin);
    $new = ContactMessage::factory()->create(['assigned_to' => $assignee->id]);
    $inProgress = ContactMessage::factory()->status(ContactMessageStatus::InProgress)->create();
    ContactMessage::factory()->status(ContactMessageStatus::Answered)->create();
    ContactMessage::factory()->status(ContactMessageStatus::Spam)->create();

    expect(ContactMessage::query()->open()->pluck('id')->all())->toEqualCanonicalizing([$new->id, $inProgress->id])
        ->and($new->assignee?->is($assignee))->toBeTrue()
        ->and($new->locale)->toBe(Locale::Fr)
        ->and($new->consent_version)->toBe(config('asr.privacy.contact_consent_version'))
        ->and($new->consented_at)->not->toBeNull();
});

test('newsletter addresses are stored lower-cased and carry signed confirmation and unsubscribe links', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create(['email' => '  Fatima.Example@Example.COM ']);
    NewsletterSubscriber::factory()->confirmed()->create();

    $confirmation = $subscriber->confirmationUrl();
    $unsubscribe = $subscriber->unsubscribeUrl();

    expect($subscriber->email)->toBe('fatima.example@example.com')
        ->and($subscriber->status)->toBe(NewsletterSubscriptionStatus::Pending)
        ->and($subscriber->locale)->toBe(Locale::Ar)
        ->and(NewsletterSubscriber::query()->pending()->count())->toBe(1)
        ->and(NewsletterSubscriber::query()->confirmed()->count())->toBe(1)
        ->and($confirmation)->toContain($subscriber->uuid, 'expires=', 'signature=')
        ->and(app('url')->hasValidSignature(Request::create($confirmation)))->toBeTrue()
        ->and($unsubscribe)->toContain($subscriber->uuid, 'signature=')
        ->and($unsubscribe)->not->toContain('expires=')
        ->and(app('url')->hasValidSignature(Request::create($unsubscribe)))->toBeTrue()
        ->and(app('url')->hasValidSignature(Request::create($unsubscribe.'x')))->toBeFalse();

    $this->travel((int) config('asr.privacy.newsletter_confirmation_hours') + 1)->hours();

    expect(app('url')->hasValidSignature(Request::create($confirmation)))->toBeFalse()
        ->and(app('url')->hasValidSignature(Request::create($unsubscribe)))->toBeTrue();
});

test('conversion events have no updated_at and cast their event', function (): void {
    $event = ConversionEvent::factory()->create();

    expect($event->event)->toBe(ConversionEventType::PageView)
        ->and($event->created_at)->not->toBeNull()
        ->and($event->getAttributes())->not->toHaveKey('updated_at')
        ->and($event->getAttributes())->not->toHaveKey('user_id');
});

test('image collections keep private originals, public conversions and raster mimes only', function (HasMedia $model, string $collection): void {
    $model->registerMediaCollections();
    $definition = $model->getMediaCollection($collection);

    expect($definition)->not->toBeNull()
        ->and($definition->diskName)->toBe('local')
        ->and($definition->conversionsDiskName)->toBe('public')
        ->and($definition->acceptsMimeTypes)->toContain('image/jpeg', 'image/png', 'image/webp')
        ->and($definition->acceptsMimeTypes)->not->toContain('image/svg+xml');
})->with([
    'page OG image' => [fn (): HasMedia => new PublicPage, PublicPage::OG_IMAGE_COLLECTION],
    'hero poster' => [fn (): HasMedia => new PageSection(['type' => SectionType::Hero]), 'poster'],
    'hero images' => [fn (): HasMedia => new PageSection(['type' => SectionType::Hero]), 'images'],
    'press photos' => [fn (): HasMedia => new PageSection(['type' => SectionType::PressPhotos]), 'photos'],
    'site image' => [fn (): HasMedia => new SiteImage, SiteImage::IMAGE_COLLECTION],
    'testimonial photo' => [fn (): HasMedia => new Testimonial, Testimonial::PHOTO_COLLECTION],
    'team photo' => [fn (): HasMedia => new TeamMember, TeamMember::PHOTO_COLLECTION],
    'outlet logo' => [fn (): HasMedia => new MediaMention, MediaMention::OUTLET_LOGO_COLLECTION],
]);

test('private files never go to the public disk', function (): void {
    $testimonial = new Testimonial;
    $testimonial->registerMediaCollections();
    $release = new AppRelease;
    $release->registerMediaCollections();

    expect($testimonial->getMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION)?->diskName)->toBe('local')
        ->and($testimonial->getMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION)?->acceptsMimeTypes)->toBe(['application/pdf', 'image/jpeg', 'image/png'])
        ->and($release->getMediaCollection(AppRelease::APK_COLLECTION)?->diskName)->toBe('local')
        ->and($release->getMediaCollection(AppRelease::APK_COLLECTION)?->acceptsMimeTypes)->toBe(AppRelease::APK_MIME_TYPES);
});

test('sections register only the media collections of their type', function (): void {
    $faq = new PageSection(['type' => SectionType::Faq]);
    $faq->registerMediaCollections();
    $hero = new PageSection(['type' => SectionType::Hero]);
    $hero->registerMediaCollections();

    expect($faq->mediaCollections)->toBe([])
        ->and(array_values(array_map(fn ($collection): string => $collection->name, $hero->mediaCollections)))->toBe(['video', 'poster', 'captions', 'images']);
});

test('public image conversions are webp, avif and thumb, plus og and download where needed', function (): void {
    config(['asr.images.avif' => true]);
    $names = function (HasMedia $model): array {
        $model->registerMediaConversions();

        return array_map(fn (Conversion $conversion): string => $conversion->getName(), $model->mediaConversions);
    };

    $expectedImage = function_exists('imageavif') ? ['webp', 'thumb', 'avif'] : ['webp', 'thumb'];

    expect($names(new SiteImage(['key' => 'placeholder.palms'])))->toBe($expectedImage)
        ->and($names(new SiteImage(['key' => SiteImage::OG_DEFAULT_KEY])))->toBe([...$expectedImage, 'og'])
        ->and($names(new PublicPage))->toBe([...$expectedImage, 'og'])
        ->and($names(new PageSection(['type' => SectionType::PressPhotos])))->toBe([...$expectedImage, 'download']);

    config(['asr.images.avif' => false]);

    expect($names(new TeamMember))->toBe(['webp', 'thumb']);

    $siteImage = new SiteImage(['key' => SiteImage::OG_DEFAULT_KEY]);
    $siteImage->registerMediaConversions();

    foreach ($siteImage->mediaConversions as $conversion) {
        expect($conversion->shouldBeQueued())->toBeFalse($conversion->getName());
    }
});

test('an uploaded site image keeps its original private and publishes re-encoded conversions only', function (): void {
    config(['asr.images.avif' => false]);
    Storage::fake('local');
    Storage::fake('public');

    $image = SiteImage::factory()->create();
    $media = $image->addMedia(UploadedFile::fake()->image('palms.jpg', 1200, 800))->toMediaCollection(SiteImage::IMAGE_COLLECTION);

    expect($media->disk)->toBe('local')
        ->and($media->conversions_disk)->toBe('public')
        ->and($media->hasGeneratedConversion('webp'))->toBeTrue()
        ->and($media->hasGeneratedConversion('thumb'))->toBeTrue();

    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot('webp'));
    Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());

    expect(Str::endsWith($media->getPathRelativeToRoot('webp'), '.webp'))->toBeTrue();
});

test('an image uploaded to the default Open Graph site image gets its og conversion and becomes the default OG image', function (): void {
    config(['asr.images.avif' => false]);
    Storage::fake('local');
    Storage::fake('public');

    $image = SiteImage::factory()->create(['key' => SiteImage::OG_DEFAULT_KEY]);
    $other = SiteImage::factory()->create(['key' => 'placeholder.palms']);
    $media = $image->addMedia(UploadedFile::fake()->image('og.jpg', 1600, 900))->toMediaCollection(SiteImage::IMAGE_COLLECTION);
    $otherMedia = $other->addMedia(UploadedFile::fake()->image('palms.jpg', 1600, 900))->toMediaCollection(SiteImage::IMAGE_COLLECTION);

    expect($media->hasGeneratedConversion('og'))->toBeTrue()
        ->and($otherMedia->hasGeneratedConversion('og'))->toBeFalse()
        ->and(app(OgImageRenderer::class)->defaultImageUrl())->toBe($media->getUrl('og'));

    Storage::disk('public')->assertExists($media->getPathRelativeToRoot('og'));
});

test('SVG uploads are refused by every image collection', function (): void {
    Storage::fake('local');
    $image = SiteImage::factory()->create();
    $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    expect(fn () => $image->addMedia($svg)->toMediaCollection(SiteImage::IMAGE_COLLECTION))
        ->toThrow(FileUnacceptableForCollection::class);
});

test('the user relations of public content resolve members of any institution', function (): void {
    $other = createInstitution();
    $member = createUser(Role::Student, ['institution_id' => $other->id]);
    $message = ContactMessage::factory()->create(['user_id' => $member->id]);

    CurrentInstitution::instance()->runFor(primaryInstitution(), function () use ($message, $member): void {
        expect(ContactMessage::query()->find($message->id)?->user?->is($member))->toBeTrue()
            ->and(User::query()->find($member->id))->toBeNull();
    });
});
