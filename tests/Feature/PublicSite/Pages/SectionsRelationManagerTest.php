<?php

use App\Enums\PublicPageKey;
use App\Enums\Role;
use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Pages\EditPublicPage;
use App\Filament\Admin\Resources\PublicPages\RelationManagers\SectionsRelationManager;
use App\Models\Activity;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\PublicSite\ContentVersion;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * The section builder (contract §3.1, §9.2): reorder through Filament's reorderTable (renormalised, ContentVersion
 * bumped, one `reordered` activity entry, the hero always first), visible Move up / Move down, show/hide, add only
 * allowed types (repeatable rich_text gets the next free anchor), unique anchors, safe hrefs, delete.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    PagesFixtures::seedSite();
    $this->admin = asAdmin();
    $this->home = PagesFixtures::page(PublicPageKey::Home);
});

function sectionsManager(PublicPage $page): Testable
{
    return Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditPublicPage::class]);
}

/**
 * @return list<string>
 */
function sectionOrder(PublicPage $page): array
{
    return PageSection::query()->where('public_page_id', $page->id)->orderBy('sort_order')->orderBy('id')
        ->get()->map(fn (PageSection $section): string => $section->type->value)->all();
}

it('lists the sections of the page in order', function (): void {
    $sections = $this->home->sections()->get();

    sectionsManager($this->home)
        ->assertOk()
        ->assertCanSeeTableRecords($sections, inOrder: true);
});

it('renders the section builder with a fixed number of section queries, whatever the number of sections', function (): void {
    DB::flushQueryLog();
    DB::enableQueryLog();

    sectionsManager($this->home)->assertOk();

    $sectionQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => str_contains($query, 'page_sections'));

    DB::disableQueryLog();

    expect($this->home->sections()->count())->toBeGreaterThan(10)
        ->and($sectionQueries)->toHaveCount(2);
});

it('renormalises a reorder, keeps the hero first, bumps the content version and logs one entry', function (): void {
    Cache::flush();
    $before = ContentVersion::current();
    $keys = $this->home->sections()->pluck('id')->map(fn (int $id): string => (string) $id)->all();

    // A crafted order that puts the hero last and swaps the next two sections.
    $hero = array_shift($keys);
    [$keys[0], $keys[1]] = [$keys[1], $keys[0]];
    $keys[] = $hero;

    sectionsManager($this->home)->call('reorderTable', $keys);

    $order = sectionOrder($this->home);

    expect($order[0])->toBe('hero')
        ->and($order[1])->toBe('partnership')
        ->and($order[2])->toBe('who_we_are')
        ->and(PageSection::query()->where('public_page_id', $this->home->id)->where('type', 'hero')->value('sort_order'))->toBe(0)
        ->and(PageSection::query()->where('public_page_id', $this->home->id)->where('type', '!=', 'hero')->orderBy('sort_order')->pluck('sort_order')->all())
        ->toBe(range(1, count($keys) - 1))
        ->and(ContentVersion::current())->toBeGreaterThan($before);

    $entries = Activity::query()->withoutGlobalScopes()->where('event', 'reordered')->get();

    expect($entries)->toHaveCount(1)
        ->and($entries->first()?->log_name)->toBe('website')
        ->and($entries->first()?->institution_id)->toBeNull()
        ->and($entries->first()?->subject_id)->toBe($this->home->id)
        ->and($entries->first()?->properties->get('order'))->toHaveCount(count($keys))
        ->and(PageSection::query()->where('public_page_id', $this->home->id)->pluck('updated_by')->unique()->all())->toBe([$this->admin->id]);

    $this->get(route('home'))->assertInertia(fn ($page) => $page->where('sections.0.type', 'hero'));
});

it('moves a section down and up with the visible buttons, never the hero', function (): void {
    $whoWeAre = PagesFixtures::section(PublicPageKey::Home, SectionType::WhoWeAre);
    $hero = PagesFixtures::section(PublicPageKey::Home, SectionType::Hero);
    $last = PageSection::query()->where('public_page_id', $this->home->id)->orderByDesc('sort_order')->firstOrFail();

    sectionsManager($this->home)
        ->assertActionHidden(TestAction::make('moveUp')->table($hero))
        ->assertActionHidden(TestAction::make('moveDown')->table($hero))
        ->assertActionHidden(TestAction::make('moveUp')->table($whoWeAre))
        ->assertActionHidden(TestAction::make('moveDown')->table($last))
        ->callAction(TestAction::make('moveDown')->table($whoWeAre));

    expect(array_slice(sectionOrder($this->home), 0, 3))->toBe(['hero', 'partnership', 'who_we_are']);

    sectionsManager($this->home)->callAction(TestAction::make('moveUp')->table($whoWeAre->fresh()));

    expect(array_slice(sectionOrder($this->home), 0, 3))->toBe(['hero', 'who_we_are', 'partnership'])
        ->and(Activity::query()->withoutGlobalScopes()->where('event', 'reordered')->count())->toBe(2);
});

it('toggles the visibility of a section but not of the hero', function (): void {
    $faq = PagesFixtures::section(PublicPageKey::Home, SectionType::Faq);
    $hero = PagesFixtures::section(PublicPageKey::Home, SectionType::Hero);

    sectionsManager($this->home)
        ->call('updateTableColumnState', 'is_visible', (string) $faq->id, false)
        ->call('updateTableColumnState', 'is_visible', (string) $hero->id, false);

    expect($faq->fresh()?->is_visible)->toBeFalse()
        ->and($hero->fresh()?->is_visible)->toBeTrue();
});

it('never deletes the hero but deletes another section', function (): void {
    $hero = PagesFixtures::section(PublicPageKey::Home, SectionType::Hero);
    $media = PagesFixtures::section(PublicPageKey::Home, SectionType::MediaMentions);

    sectionsManager($this->home)
        ->assertActionHidden(TestAction::make('delete')->table($hero))
        ->callAction(TestAction::make('delete')->table($media));

    expect($hero->fresh())->not->toBeNull()
        ->and($media->fresh())->toBeNull();
});

it('offers only allowed types that are not on the page yet, and repeatable ones with the next free anchor', function (): void {
    $manager = sectionsManager($this->home);
    $types = array_keys($manager->instance()->addableTypes());

    expect($types)->toContain('rich_text', 'newsletter_signup')
        ->not->toContain('hero', 'faq', 'story_timeline', 'app_download');

    $manager->callAction(TestAction::make('addSection')->table(), ['type' => 'rich_text'])->assertHasNoFormErrors();
    $manager->callAction(TestAction::make('addSection')->table(), ['type' => 'rich_text'])->assertHasNoFormErrors();
    $manager->callAction(TestAction::make('addSection')->table(), ['type' => 'hero'])->assertHasFormErrors(['type']);

    $added = PageSection::query()->where('public_page_id', $this->home->id)->where('type', 'rich_text')->orderBy('id')->get();

    expect($added->pluck('anchor')->all())->toBe(['rich-text', 'rich-text-2'])
        ->and($added->last()?->sort_order)->toBe(PageSection::query()->where('public_page_id', $this->home->id)->max('sort_order'))
        ->and($added->first()?->is_visible)->toBeTrue();

    $impact = PagesFixtures::page(PublicPageKey::Impact);

    sectionsManager($impact)->callAction(TestAction::make('addSection')->table(), ['type' => 'rich_text']);

    expect(PageSection::query()->where('public_page_id', $impact->id)->where('type', 'rich_text')->orderBy('id')->pluck('anchor')->all())
        ->toBe(['rich-text', 'rich-text-2']);
});

it('edits a section, keeps the content keys its form does not edit and records the editor', function (): void {
    $section = PagesFixtures::section(PublicPageKey::About, SectionType::StoryTimeline);
    $about = PagesFixtures::page(PublicPageKey::About);

    sectionsManager($about)
        ->callAction(TestAction::make('edit')->table($section), [
            'heading' => ['ar' => 'قصتنا الجديدة', 'fr' => 'Notre nouvelle histoire', 'en' => ''],
            'content' => [
                'eyebrow' => ['ar' => 'من نحن', 'fr' => null, 'en' => null],
                'story_heading' => ['ar' => 'البداية', 'fr' => 'Le début', 'en' => 'The beginning'],
            ],
        ])
        ->assertHasNoFormErrors();

    $section->refresh();

    expect($section->getTranslations('heading'))->toBe(['ar' => 'قصتنا الجديدة', 'fr' => 'Notre nouvelle histoire'])
        ->and($section->contentValue('story_heading.fr'))->toBe('Le début')
        ->and($section->contentValue('timeline_heading.ar'))->toBe('محطات بارزة')
        ->and($section->contentValue('eyebrow.ar'))->toBe('من نحن')
        ->and($section->updated_by)->toBe($this->admin->id);
});

it('refuses a duplicate anchor and an unsafe href', function (): void {
    $about = PagesFixtures::page(PublicPageKey::About);
    $agreement = PagesFixtures::section(PublicPageKey::About, SectionType::Agreement);

    sectionsManager($about)
        ->callAction(TestAction::make('edit')->table($agreement), ['anchor' => 'story-timeline'])
        ->assertHasFormErrors(['anchor']);

    sectionsManager($about)
        ->callAction(TestAction::make('edit')->table($agreement), ['content' => ['link_href' => 'javascript:alert(1)']])
        ->assertHasFormErrors(['content.link_href']);

    expect($agreement->fresh()?->anchor)->toBe('agreement');
});

it('lets the media cell reorder and edit sections', function (): void {
    $this->actingAs(createUser(Role::MediaCell));
    $keys = $this->home->sections()->pluck('id')->map(fn (int $id): string => (string) $id)->reverse()->values()->all();

    sectionsManager($this->home)->call('reorderTable', $keys);

    expect(sectionOrder($this->home)[0])->toBe('hero')
        ->and(sectionOrder($this->home)[1])->toBe('values_block');
});
