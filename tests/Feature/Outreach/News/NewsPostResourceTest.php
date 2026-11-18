<?php

use App\Enums\NewsCategory;
use App\Filament\Admin\Resources\News\Pages\CreateNewsPost;
use App\Filament\Admin\Resources\News\Pages\EditNewsPost;
use App\Filament\Admin\Resources\News\Pages\ListNewsPosts;
use App\Models\NewsPost;
use App\Support\News\NewsException;
use App\Support\News\NewsService;
use Filament\Actions\ForceDeleteAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Outreach\Support\OutreachWorld;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * News articles in /admin (Phase 8 contract §8.2, ADR P8-F, QA-003): CRUD by administrators and the media cell (never
 * permanent deletion for the media cell), slug rules, sanitized bodies, cover original private with a public
 * re-encoded card (no EXIF/GPS), publish now / unpublish.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newsFormData(array $overrides = []): array
{
    return array_replace([
        'title' => ['ar' => 'يوم تطوعي في المكتبة المركزية', 'fr' => 'Journée de bénévolat à la bibliothèque', 'en' => null],
        'excerpt' => ['ar' => 'تنظيف وترتيب الرفوف بمشاركة الطلبة.', 'fr' => null, 'en' => null],
        'body' => ['ar' => '<p>شارك الطلبة في ترتيب المكتبة المركزية.</p>', 'fr' => null, 'en' => null],
        'slug' => '',
        'category' => NewsCategory::EventRecap->value,
        'published_at' => null,
        'is_featured' => false,
    ], $overrides);
}

it('lets the media cell create an article with a slug from the French title and itself as author', function (): void {
    $this->actingAs($this->world->mediaCell);

    Livewire::test(CreateNewsPost::class)
        ->fillForm(newsFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $post = NewsPost::query()->where('slug', 'journee-de-benevolat-a-la-bibliotheque')->sole();

    expect($post->getTranslation('title', 'ar'))->toBe('يوم تطوعي في المكتبة المركزية')
        ->and($post->getTranslations('title'))->toHaveKeys(['ar', 'fr'])->not->toHaveKey('en')
        ->and($post->author_id)->toBe($this->world->mediaCell->id)
        ->and($post->published_at)->toBeNull()
        ->and($post->category)->toBe(NewsCategory::EventRecap);
});

it('falls back to a news-<uuid> slug and suffixes generated slugs that are taken, trashed ones included', function (): void {
    $service = app(NewsService::class);
    $actor = $this->world->national;

    $arabicOnly = $service->save($actor, null, newsFormData(['title' => ['ar' => 'خبر بالعربية فقط']]));
    expect($arabicOnly->slug)->toBe('news-'.substr(str_replace('-', '', $arabicOnly->uuid), 0, 8));

    $first = $service->save($actor, null, newsFormData());
    $first->delete();
    $second = $service->save($actor, null, newsFormData());

    expect($first->slug)->toBe('journee-de-benevolat-a-la-bibliotheque')
        ->and($second->slug)->toBe('journee-de-benevolat-a-la-bibliotheque-2');
});

it('refuses an invalid or taken slug, trashed articles included', function (): void {
    $this->actingAs($this->world->national);
    $this->world->draftPost->delete();

    Livewire::test(CreateNewsPost::class)
        ->fillForm(newsFormData(['slug' => 'Not A Slug!']))
        ->call('create')
        ->assertHasFormErrors(['slug']);

    Livewire::test(CreateNewsPost::class)
        ->fillForm(newsFormData(['slug' => 'draft-article']))
        ->call('create')
        ->assertHasFormErrors(['slug']);

    expect(fn () => app(NewsService::class)->save($this->world->national, null, newsFormData(['slug' => 'launch-of-the-platform'])))
        ->toThrow(NewsException::class, __('news.errors.slug_taken'));
});

it('sanitizes bodies per locale and keeps titles and excerpts as plain text', function (): void {
    $post = app(NewsService::class)->save($this->world->national, null, newsFormData([
        'title' => ['ar' => '<b>عنوان</b>', 'fr' => null, 'en' => null],
        'excerpt' => ['ar' => '<i>مقتطف</i>', 'fr' => null, 'en' => null],
        'body' => [
            'ar' => '<p onclick="alert(1)">نص <script>alert(1)</script><a href="javascript:alert(1)">رابط</a></p>',
            'fr' => '<p>Texte<iframe src="https://evil.example"></iframe></p>',
            'en' => '',
        ],
    ]));

    expect($post->getTranslation('title', 'ar'))->toBe('عنوان')
        ->and($post->getTranslation('excerpt', 'ar'))->toBe('مقتطف')
        ->and($post->getTranslation('body', 'ar'))->not->toContain('script', 'onclick', 'javascript')->toContain('نص')
        ->and($post->getTranslation('body', 'fr'))->not->toContain('iframe')->toContain('Texte')
        ->and($post->getTranslations('body'))->not->toHaveKey('en');
});

it('requires the Arabic title and body', function (): void {
    expect(fn () => app(NewsService::class)->save($this->world->national, null, newsFormData(['title' => ['fr' => 'Titre']])))
        ->toThrow(NewsException::class, __('news.errors.title_required'))
        ->and(fn () => app(NewsService::class)->save($this->world->national, null, newsFormData(['body' => ['ar' => '<p><script>x</script></p>']])))
        ->toThrow(NewsException::class, __('news.errors.body_required'));
});

it('updates an article and keeps its slug when the field is emptied', function (): void {
    $this->actingAs($this->world->national);
    $post = $this->world->publishedPost;

    Livewire::test(EditNewsPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['title' => ['ar' => 'عنوان جديد', 'fr' => 'Nouveau titre', 'en' => null], 'slug' => '', 'is_featured' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $post->refresh();

    expect($post->getTranslation('title', 'fr'))->toBe('Nouveau titre')
        ->and($post->slug)->toBe('launch-of-the-platform')
        ->and($post->is_featured)->toBeFalse();
});

it('keeps the cover original private and publishes only its re-encoded card conversion (QA-003)', function (): void {
    Storage::fake('public');
    Storage::fake('local');
    $this->actingAs($this->world->national);
    $post = $this->world->publishedPost;
    $upload = ContentFixtures::jpegWithGps('cover.jpg', 1600, 900);

    expect(exif_read_data($upload->getRealPath()))->toHaveKey('GPSLatitude');

    Livewire::test(EditNewsPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['cover' => $upload])
        ->call('save')
        ->assertHasNoFormErrors();

    $cover = $post->refresh()->getFirstMedia(NewsPost::COVER_COLLECTION);
    $publicFiles = Storage::disk('public')->allFiles();

    expect($cover)->not->toBeNull()
        ->and($cover?->disk)->toBe('local')
        ->and(Storage::disk('local')->exists((string) $cover?->getPathRelativeToRoot()))->toBeTrue()
        ->and($post->coverUrl())->toContain('card')
        ->and($publicFiles)->not->toBeEmpty()
        ->and(collect($publicFiles)->filter(fn (string $path): bool => basename($path) === 'cover.jpg')->all())->toBe([]);

    foreach ($publicFiles as $path) {
        expect(ContentFixtures::hasGpsMetadata(Storage::disk('public')->path($path)))->toBeFalse("{$path} keeps metadata");
    }
});

it('publishes now and unpublishes from the list', function (): void {
    $this->actingAs($this->world->mediaCell);
    $draft = $this->world->draftPost;

    Livewire::test(ListNewsPosts::class)
        ->callTableAction('publish', $draft)
        ->assertHasNoTableActionErrors();

    expect($draft->refresh()->isPublished())->toBeTrue();

    Livewire::test(ListNewsPosts::class)
        ->callTableAction('unpublish', $draft)
        ->assertHasNoTableActionErrors();

    expect($draft->refresh()->published_at)->toBeNull();
});

it('publishes a scheduled article at once', function (): void {
    $scheduled = NewsPost::factory()->scheduled()->create();

    app(NewsService::class)->publish($this->world->national, $scheduled);

    expect($scheduled->refresh()->isPublished())->toBeTrue();
});

it('lets the media cell delete and restore but never force delete', function (): void {
    $this->actingAs($this->world->mediaCell);
    $post = $this->world->publishedPost;
    $post->delete();

    Livewire::test(EditNewsPost::class, ['record' => $post->getRouteKey()])
        ->assertActionVisible('restore')
        ->assertActionHidden(ForceDeleteAction::class);

    $this->actingAs($this->world->national);

    Livewire::test(EditNewsPost::class, ['record' => $post->getRouteKey()])
        ->assertActionVisible(ForceDeleteAction::class);
});

it('refuses writes to members without the news permissions', function (): void {
    expect(fn () => app(NewsService::class)->save($this->world->admin['a'], null, newsFormData()))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(NewsService::class)->publish($this->world->teacher['a'], $this->world->draftPost))
        ->toThrow(AuthorizationException::class);
});
