<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Enums\ShowcaseDataset;
use App\Enums\TestimonialAudience;
use App\Models\Organization;
use App\Models\Testimonial;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\Featured\FeaturedContentProvider;
use App\Support\PublicSite\Sections\Presenters\TestimonialsPresenter;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Testimonials section presenter (contract §3.2, §3.4, Law 18-07): approved testimonials with consent only, audience
 * filter, photo only with photo consent, video only with video consent, FeaturedContent reflections, then the
 * fictional showcase dataset in showcase environments only, else empty.
 */

/**
 * A teacher reflection provider (Phase 4 extension point).
 */
final class ContentLibraryReflectionsProvider implements FeaturedContentProvider
{
    public function items(string $locale, int $limit): array
    {
        return [[
            'id' => 'reflection-1', 'audience' => 'teacher', 'quote' => 'Reflection', 'quote_lang' => null, 'name' => 'A. Teacher',
            'name_lang' => null, 'role' => null, 'role_lang' => null, 'context' => null, 'context_lang' => null, 'organization' => null,
            'organization_lang' => null, 'initials' => 'AT', 'video_url' => null, 'photo' => null,
        ]];
    }
}

function presentTestimonials(?array $options = null, PublicPageKey $page = PublicPageKey::Home, Locale $locale = Locale::Ar): SectionPayload
{
    return app(TestimonialsPresenter::class)->present(
        ContentFixtures::section(SectionType::Testimonials, $options ?? ['audiences' => null, 'limit' => 6, 'show_consent_note' => true], $page),
        ContentFixtures::context($page, $locale),
    );
}

it('shows approved testimonials with consent only, featured first', function (): void {
    $approved = Testimonial::factory()->approved()->create(['sort_order' => 1]);
    $featured = Testimonial::factory()->approved()->create(['sort_order' => 5, 'is_featured' => true]);
    Testimonial::factory()->pending()->withConsent()->create();
    Testimonial::factory()->rejected()->withConsent()->create();
    Testimonial::factory()->approved()->create(['consent_given_at' => null]);

    $payload = presentTestimonials();

    expect($payload->source)->toBe(SectionSource::Live)
        ->and(array_column($payload->data['items'], 'id'))->toBe([$featured->uuid, $approved->uuid])
        ->and($payload->data['show_consent_note'])->toBeTrue();
});

it('filters by the audiences of the section and applies the limit', function (): void {
    Testimonial::factory()->approved()->audience(TestimonialAudience::Teacher)->create();
    $student = Testimonial::factory()->approved()->audience(TestimonialAudience::Student)->create(['sort_order' => 1]);
    $alumni = Testimonial::factory()->approved()->audience(TestimonialAudience::Alumni)->create(['sort_order' => 2]);
    Testimonial::factory()->approved()->audience(TestimonialAudience::Student)->create(['sort_order' => 3]);

    $payload = presentTestimonials(['audiences' => ['student', 'alumni'], 'limit' => 2], PublicPageKey::ForStudents);

    expect(array_column($payload->data['items'], 'id'))->toBe([$student->uuid, $alumni->uuid])
        ->and(array_column($payload->data['items'], 'audience'))->toBe(['student', 'alumni']);
});

it('publishes a photo only with photo consent, never the original', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $withConsent = Testimonial::factory()->approved()->create(['consent_photo' => true, 'sort_order' => 1]);
    $withoutConsent = Testimonial::factory()->approved()->create(['consent_photo' => false, 'sort_order' => 2]);

    foreach ([$withConsent, $withoutConsent] as $testimonial) {
        $testimonial->addMedia(UploadedFile::fake()->image('face.jpg', 600, 600))->toMediaCollection(Testimonial::PHOTO_COLLECTION);
    }

    $items = presentTestimonials()->data['items'];

    expect($items[0]['photo'])->not->toBeNull()
        ->and($items[0]['photo']['src'])->toContain('/storage/')
        ->and($items[0]['photo']['src'])->toEndWith('.webp')
        ->and($items[0]['photo']['webp_srcset'])->not->toBeNull()
        ->and($items[1]['photo'])->toBeNull()
        ->and($items[1]['initials'])->not->toBe('');
});

it('publishes a YouTube video only with video consent', function (): void {
    $video = Testimonial::factory()->approved()->create([
        'consent_video' => true, 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'sort_order' => 1,
    ]);
    Testimonial::factory()->approved()->create([
        'consent_video' => false, 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'sort_order' => 2,
    ]);
    Testimonial::factory()->approved()->create([
        'consent_video' => true, 'video_url' => 'javascript:alert(1)', 'sort_order' => 3,
    ]);

    $items = presentTestimonials()->data['items'];

    expect($items[0]['id'])->toBe($video->uuid)
        ->and($items[0]['video_url'])->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        ->and($items[1]['video_url'])->toBeNull()
        ->and($items[2]['video_url'])->toBeNull();
});

it('resolves texts in the page language with the language of a fallback', function (): void {
    $organization = Organization::factory()->create(['name' => ['ar' => 'جمعية الواحة', 'fr' => 'Association Oasis', 'en' => 'Oasis Association']]);

    Testimonial::factory()->approved()->audience(TestimonialAudience::Partner)->create([
        'author_name' => ['ar' => 'سليم بن علي', 'fr' => 'Slim Benali', 'en' => 'Slim Benali'],
        'quote' => ['ar' => 'شهادة بالعربية فقط.'],
        'organization_id' => $organization->id,
    ]);

    $item = presentTestimonials(page: PublicPageKey::ForPartners, locale: Locale::Fr)->data['items'][0];

    expect($item['name'])->toBe('Slim Benali')
        ->and($item['name_lang'])->toBeNull()
        ->and($item['quote'])->toBe('شهادة بالعربية فقط.')
        ->and($item['quote_lang'])->toBe('ar')
        ->and($item['organization'])->toBe('Association Oasis')
        ->and($item['initials'])->toBe('SB');
});

it('adds the reflections of FeaturedContent as live items', function (): void {
    app(FeaturedContent::class)->extend(FeaturedContent::REFLECTIONS, ContentLibraryReflectionsProvider::class);

    $payload = presentTestimonials();

    expect($payload->source)->toBe(SectionSource::Live)
        ->and(array_column($payload->data['items'], 'id'))->toBe(['reflection-1']);
});

it('falls back to the demo dataset in showcase environments only', function (): void {
    ContentFixtures::showcaseMode();

    $payload = presentTestimonials(['audiences' => ['teacher'], 'limit' => 6], PublicPageKey::ForTeachers, Locale::En);

    expect($payload->source)->toBe(SectionSource::Showcase)
        ->and($payload->data['items'])->not->toBeEmpty()
        ->and(array_unique(array_column($payload->data['items'], 'audience')))->toBe(['teacher'])
        ->and(array_column($payload->data['items'], 'photo'))->each->toBeNull()
        ->and(array_column($payload->data['items'], 'video_url'))->each->toBeNull()
        ->and($payload->data['items'][0]['id'])->toStartWith('showcase-');
});

it('shows the Arabic name of a demo author on Arabic pages and the Latin spelling elsewhere', function (): void {
    ContentFixtures::showcaseMode();

    $arabic = presentTestimonials(['audiences' => ['partner']], PublicPageKey::ForPartners, Locale::Ar)->data['items'][0];
    $french = presentTestimonials(['audiences' => ['partner']], PublicPageKey::ForPartners, Locale::Fr)->data['items'][0];

    expect($arabic['name'])->toMatch('/\p{Arabic}/u')
        ->and($french['name'])->not->toMatch('/\p{Arabic}/u')
        ->and($french['organization'])->not->toBeNull();
});

it('maps every testimonial role of the showcase vocabulary to an audience', function (string $role): void {
    expect(TestimonialsPresenter::audienceFromShowcase($role))->toBeInstanceOf(TestimonialAudience::class);
})->with(ShowcaseRepository::ENUM_FIELDS['testimonials']['role']);

it('maps every role used by the demo dataset', function (): void {
    foreach (ShowcaseRepository::read(ShowcaseDataset::Testimonials) as $item) {
        expect(TestimonialsPresenter::audienceFromShowcase($item['role']))->not->toBeNull();
    }
});

it('is empty in production without approved testimonials', function (): void {
    ContentFixtures::productionMode();
    Testimonial::factory()->pending()->withConsent()->create();

    $payload = presentTestimonials();

    expect($payload->source)->toBe(SectionSource::Empty)
        ->and($payload->data['items'])->toBe([]);
});
