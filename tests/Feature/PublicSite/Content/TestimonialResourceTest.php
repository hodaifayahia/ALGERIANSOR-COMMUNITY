<?php

use App\Enums\Role;
use App\Enums\TestimonialAudience;
use App\Enums\TestimonialStatus;
use App\Filament\Admin\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Admin\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Admin\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Admin\Resources\Testimonials\Support\TestimonialWorkflow;
use App\Models\Activity;
use App\Models\Testimonial;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Testimonials resource (contract §9.2, §8.5, §13.1 T3): create and validation, the review workflow (approve only with
 * consent, reject with a reason, archive), an edited approved testimonial back to pending, consent withdrawal, and the
 * private consent document visible and downloadable only with ViewConsent:Testimonial (never by the media cell).
 */

/**
 * @return array<string, mixed>
 */
function testimonialFormData(array $overrides = []): array
{
    return array_replace([
        'audience' => TestimonialAudience::Student->value,
        'author_name' => ['ar' => 'زينب بوعامر', 'fr' => 'Zineb Bouamer', 'en' => 'Zineb Bouamer'],
        'author_role' => ['ar' => 'طالبة ماستر', 'fr' => null, 'en' => null],
        'context' => ['ar' => null, 'fr' => null, 'en' => null],
        'quote' => ['ar' => 'تجربة غيّرت نظرتي إلى العمل التطوعي.', 'fr' => null, 'en' => null],
        'video_url' => null,
        'consent_given_at' => null,
        'consent_photo' => false,
        'consent_video' => false,
        'is_featured' => false,
        'sort_order' => 0,
    ], $overrides);
}

/**
 * @return list<string>
 */
function testimonialEvents(Testimonial $testimonial): array
{
    return Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $testimonial->getMorphClass())
        ->where('subject_id', $testimonial->getKey())
        ->orderBy('id')
        ->pluck('event')
        ->all();
}

it('creates a pending testimonial and records who recorded the consent', function (): void {
    $admin = ContentFixtures::signInAdmin();

    Livewire::test(CreateTestimonial::class)
        ->fillForm(testimonialFormData(['consent_given_at' => now()->subDay()->format('Y-m-d H:i:s'), 'consent_photo' => true]))
        ->call('create')
        ->assertHasNoFormErrors();

    $testimonial = Testimonial::query()->sole();

    expect($testimonial->status)->toBe(TestimonialStatus::Pending)
        ->and($testimonial->getTranslation('author_name', 'fr'))->toBe('Zineb Bouamer')
        ->and($testimonial->consent_recorded_by)->toBe($admin->id)
        ->and($testimonial->consent_photo)->toBeTrue();
});

it('validates the Arabic texts and accepts only YouTube video links', function (?string $url, bool $valid): void {
    ContentFixtures::signInAdmin();

    $test = Livewire::test(CreateTestimonial::class)
        ->fillForm(testimonialFormData(['video_url' => $url]))
        ->call('create');

    $valid ? $test->assertHasNoFormErrors() : $test->assertHasFormErrors(['video_url']);
})->with([
    'youtube' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', true],
    'short link' => ['https://youtu.be/dQw4w9WgXcQ', true],
    'script' => ['javascript:alert(1)', false],
    'data' => ['data:text/html,<script>alert(1)</script>', false],
    'other host' => ['https://video.example.test/watch?v=1', false],
]);

it('requires the quote and the author in Arabic', function (): void {
    ContentFixtures::signInAdmin();

    Livewire::test(CreateTestimonial::class)
        ->fillForm(testimonialFormData([
            'author_name' => ['ar' => '', 'fr' => 'Name', 'en' => null],
            'quote' => ['ar' => '', 'fr' => 'Citation', 'en' => null],
        ]))
        ->call('create')
        ->assertHasFormErrors(['author_name.ar' => 'required', 'quote.ar' => 'required']);
});

it('approves a testimonial only once consent is recorded', function (): void {
    $admin = ContentFixtures::signInAdmin();
    $withoutConsent = Testimonial::factory()->pending()->create();
    $withConsent = Testimonial::factory()->pending()->withConsent()->create();

    Livewire::test(ListTestimonials::class)
        ->assertActionHidden(TestAction::make('approve')->table($withoutConsent))
        ->assertActionVisible(TestAction::make('approve')->table($withConsent))
        ->callAction(TestAction::make('approve')->table($withConsent));

    expect($withConsent->refresh()->status)->toBe(TestimonialStatus::Approved)
        ->and($withConsent->approved_by)->toBe($admin->id)
        ->and($withConsent->approved_at)->not->toBeNull()
        ->and(testimonialEvents($withConsent))->toBe(['created', TestimonialWorkflow::EVENT_APPROVED])
        ->and(fn () => TestimonialWorkflow::approve($withoutConsent, $admin))->toThrow(HttpException::class);

    expect($withoutConsent->refresh()->status)->toBe(TestimonialStatus::Pending);
});

it('rejects a pending testimonial with a reason only', function (): void {
    ContentFixtures::signInAdmin();
    $testimonial = Testimonial::factory()->pending()->withConsent()->create();

    Livewire::test(ListTestimonials::class)
        ->callAction(TestAction::make('reject')->table($testimonial), data: ['reason' => ''])
        ->assertHasFormErrors(['reason' => 'required']);

    expect($testimonial->refresh()->status)->toBe(TestimonialStatus::Pending);

    Livewire::test(ListTestimonials::class)
        ->callAction(TestAction::make('reject')->table($testimonial), data: ['reason' => 'الاستمارة غير موقّعة.'])
        ->assertHasNoFormErrors();

    expect($testimonial->refresh())
        ->status->toBe(TestimonialStatus::Rejected)
        ->rejection_reason->toBe('الاستمارة غير موقّعة.')
        ->and(testimonialEvents($testimonial))->toContain(TestimonialWorkflow::EVENT_REJECTED);
});

it('archives a testimonial', function (): void {
    ContentFixtures::signInAdmin();
    $testimonial = Testimonial::factory()->approved()->create(['is_featured' => true]);

    Livewire::test(ListTestimonials::class)
        ->callAction(TestAction::make('archive')->table($testimonial));

    expect($testimonial->refresh())
        ->status->toBe(TestimonialStatus::Archived)
        ->is_featured->toBeFalse()
        ->and(testimonialEvents($testimonial))->toContain(TestimonialWorkflow::EVENT_ARCHIVED);
});

it('sends an approved testimonial back to review when its quote changes', function (): void {
    ContentFixtures::signInAdmin();
    $testimonial = Testimonial::factory()->approved()->create();

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->fillForm(['quote' => ['ar' => 'نص جديد للشهادة.', 'fr' => null, 'en' => null]])
        ->call('save')
        ->assertHasNoFormErrors();

    $testimonial->refresh();
    $entry = Activity::query()->withoutGlobalScopes()->where('subject_id', $testimonial->id)->where('event', 'updated')->latest('id')->first();

    expect($testimonial->status)->toBe(TestimonialStatus::Pending)
        ->and($testimonial->approved_at)->toBeNull()
        ->and($entry)->not->toBeNull()
        ->and($entry?->institution_id)->toBeNull()
        ->and(data_get($entry?->attribute_changes, 'attributes.status') ?? data_get($entry?->properties, 'attributes.status'))->toBe('pending');
});

it('keeps an approved testimonial approved when only its order changes', function (): void {
    ContentFixtures::signInAdmin();
    $testimonial = Testimonial::factory()->approved()->create(['sort_order' => 1]);

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->fillForm(['sort_order' => 7])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($testimonial->refresh())
        ->status->toBe(TestimonialStatus::Approved)
        ->sort_order->toBe(7);
});

it('sends an approved testimonial back to review when its photo changes', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    ContentFixtures::signInAdmin();
    $testimonial = Testimonial::factory()->approved()->create();

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->fillForm(['photo' => UploadedFile::fake()->image('face.jpg', 400, 400)])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($testimonial->refresh()->status)->toBe(TestimonialStatus::Pending)
        ->and($testimonial->getFirstMedia(Testimonial::PHOTO_COLLECTION)?->disk)->toBe('local');
});

it('withdraws consent: fields cleared, files deleted, archived, logged', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    ContentFixtures::signInAdmin();

    $testimonial = Testimonial::factory()->approved()->create(['consent_video' => true, 'is_featured' => true]);
    $testimonial->addMedia(UploadedFile::fake()->image('face.jpg', 400, 400))->toMediaCollection(Testimonial::PHOTO_COLLECTION);
    $testimonial->addMedia(UploadedFile::fake()->createWithContent('consent.pdf', "%PDF-1.4\n% consent"))->toMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION);

    $photoPath = $testimonial->getFirstMedia(Testimonial::PHOTO_COLLECTION)?->getPathRelativeToRoot();

    Livewire::test(ListTestimonials::class)
        ->callAction(TestAction::make('withdrawConsent')->table($testimonial));

    $testimonial->refresh();

    expect($testimonial)
        ->status->toBe(TestimonialStatus::Archived)
        ->consent_given_at->toBeNull()
        ->consent_photo->toBeFalse()
        ->consent_video->toBeFalse()
        ->is_featured->toBeFalse()
        ->and($testimonial->getMedia(Testimonial::PHOTO_COLLECTION))->toHaveCount(0)
        ->and($testimonial->getMedia(Testimonial::CONSENT_DOCUMENT_COLLECTION))->toHaveCount(0)
        ->and(Storage::disk('local')->exists((string) $photoPath))->toBeFalse()
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and(testimonialEvents($testimonial))->toContain(TestimonialWorkflow::EVENT_CONSENT_WITHDRAWN);

    $entry = Activity::query()->withoutGlobalScopes()->where('event', TestimonialWorkflow::EVENT_CONSENT_WITHDRAWN)->sole();

    expect($entry->institution_id)->toBeNull()
        ->and($entry->log_name)->toBe('website');
});

it('keeps the consent document private and downloadable by administrators only', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    ContentFixtures::signInAdmin();

    $testimonial = Testimonial::factory()->withConsent()->create();
    $testimonial->addMedia(UploadedFile::fake()->createWithContent('consent.pdf', '%PDF-1.4 consent'))->toMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION);
    $document = $testimonial->getFirstMedia(Testimonial::CONSENT_DOCUMENT_COLLECTION);

    expect($document?->disk)->toBe('local')
        ->and($document?->generated_conversions)->toBe([])
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->assertFormFieldVisible('consent_document')
        ->assertActionVisible('downloadConsentDocument')
        ->callAction('downloadConsentDocument')
        ->assertFileDownloaded('consent.pdf');
});

it('hides and refuses the consent document to the media cell', function (): void {
    Storage::fake('local');
    $member = ContentFixtures::signIn(createUser(Role::MediaCell));

    $testimonial = Testimonial::factory()->withConsent()->create();
    $testimonial->addMedia(UploadedFile::fake()->createWithContent('consent.pdf', '%PDF-1.4 consent'))->toMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION);

    expect($member->can('viewConsent', $testimonial))->toBeFalse();

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->assertSuccessful()
        ->assertFormFieldHidden('consent_document')
        ->assertActionHidden('downloadConsentDocument');

    Livewire::test(ListTestimonials::class)
        ->assertActionHidden(TestAction::make('downloadConsentDocument')->table($testimonial))
        ->assertActionVisible(TestAction::make('approve')->table($testimonial));
});

it('keeps the consent document when the media cell saves the testimonial', function (): void {
    Storage::fake('local');
    ContentFixtures::signIn(createUser(Role::MediaCell));

    $testimonial = Testimonial::factory()->withConsent()->create();
    $testimonial->addMedia(UploadedFile::fake()->createWithContent('consent.pdf', '%PDF-1.4 consent'))->toMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION);

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->fillForm(['sort_order' => 3])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($testimonial->refresh()->getMedia(Testimonial::CONSENT_DOCUMENT_COLLECTION))->toHaveCount(1);
});
