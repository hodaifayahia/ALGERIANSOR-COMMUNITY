<?php

use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Pages\EditPublicPage;
use App\Filament\Admin\Resources\PublicPages\RelationManagers\SectionsRelationManager;
use App\Filament\Admin\Resources\PublicPages\Sections\GenericSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\PublicSite\Sections\SectionRegistry;
use Database\Seeders\CauseSeeder;
use Database\Seeders\FacultySeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * Every section type's edit form (contract §9.2, §9.3, §13.1 T4; re-run by the integrator after all tracks): the
 * slide-over of the sections relation manager renders and saves the seeded record of that type unchanged, and every
 * field of a type form sits under `content.` or `options.`.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    // The essential reference data a real install has (seeded section content refers to causes and faculties).
    $this->seed([FacultySeeder::class, CauseSeeder::class]);
    PagesFixtures::seedSite();
    asAdmin();
});

/**
 * The seeded section of the type, or a new one on the first page that allows it (types not seeded by default).
 */
function sectionOfType(SectionType $type): PageSection
{
    $section = PageSection::query()->where('type', $type->value)->orderBy('id')->first();

    if ($section !== null) {
        return $section;
    }

    $page = PublicPage::query()->where('key', $type->allowedPages()[0]->value)->firstOrFail();

    return PageSection::factory()->forType($type)->create([
        'public_page_id' => $page->id,
        'anchor' => SectionsRelationManager::nextFreeAnchor($page, $type),
        'sort_order' => 99,
    ]);
}

/**
 * @param  array<mixed>  $components
 * @return list<string>
 */
function fieldPaths(array $components): array
{
    $paths = [];

    foreach ($components as $component) {
        if ($component instanceof Field) {
            $paths[] = $component->getName();

            continue;
        }

        $children = $component->getDefaultChildComponents();
        $paths = [...$paths, ...fieldPaths(is_array($children) ? $children : [])];
    }

    return $paths;
}

it('renders and saves the edit form of the type unchanged', function (SectionType $type): void {
    $section = sectionOfType($type);
    $content = $section->content ?? [];
    $options = $section->options ?? [];

    Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $section->page, 'pageClass' => EditPublicPage::class])
        ->mountAction(TestAction::make('edit')->table($section))
        ->assertActionMounted(TestAction::make('edit')->table($section))
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $section->refresh();

    expect($section->type)->toBe($type)
        ->and(array_keys($section->content ?? []))->toContain(...array_keys($content))
        ->and(array_keys($section->options ?? []))->toContain(...array_keys($options));
})->with(fn (): array => array_combine(
    array_map(fn (SectionType $type): string => $type->value, SectionType::cases()),
    array_map(fn (SectionType $type): array => [$type], SectionType::cases()),
));

it('puts every field of a type form under content. or options.', function (SectionType $type): void {
    $form = app(SectionRegistry::class)->formFor($type);

    if ($form === GenericSectionForm::class) {
        expect($form)->toBe(GenericSectionForm::class);

        return;
    }

    foreach (fieldPaths($form::components()) as $path) {
        expect(str_starts_with($path, 'content.') || str_starts_with($path, 'options.') || in_array($path, $type->mediaCollections(), true))
            ->toBeTrue("{$type->value}: {$path}");
    }
})->with(fn (): array => array_combine(
    array_map(fn (SectionType $type): string => $type->value, SectionType::cases()),
    array_map(fn (SectionType $type): array => [$type], SectionType::cases()),
));

it('gives every list of the section forms visible Move up / Move down buttons (WCAG 2.5.7)', function (): void {
    $repeaters = [];

    foreach (SectionType::cases() as $type) {
        if (app(SectionRegistry::class)->formFor($type) === GenericSectionForm::class) {
            continue;
        }

        $section = sectionOfType($type);
        $manager = Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $section->page, 'pageClass' => EditPublicPage::class])
            ->mountAction(TestAction::make('edit')->table($section));

        foreach ($manager->instance()->getSchema('mountedActionSchema0')?->getFlatComponents(withHidden: true) ?? [] as $component) {
            if ($component instanceof Repeater) {
                $repeaters["{$type->value}: {$component->getStatePath()}"] = $component->isReorderableWithButtons();
            }
        }
    }

    expect(array_keys($repeaters))->toContain('feature_tour: mountedActions.0.data.content.tabs')
        ->and(array_filter(array_keys($repeaters), fn (string $key): bool => str_contains($key, '.bullets')))->not->toBeEmpty()
        ->and(array_keys(array_filter($repeaters, fn (bool $withButtons): bool => ! $withButtons)))->toBe([]);
});

it('puts the files of an upload in order with buttons, the alternative to dragging them', function (): void {
    PagesFixtures::fakeDisks();
    $section = sectionOfType(SectionType::ImpactReports);
    $first = $section->addMedia(UploadedFile::fake()->createWithContent('rapport-2024.pdf', "%PDF-1.4\n%2024\n"))->toMediaCollection('reports');
    $second = $section->addMedia(UploadedFile::fake()->createWithContent('rapport-2025.pdf', "%PDF-1.4\n%2025\n"))->toMediaCollection('reports');

    Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $section->page, 'pageClass' => EditPublicPage::class])
        ->mountAction(TestAction::make('edit')->table($section))
        ->assertActionVisible(TestAction::make('orderFiles')->schemaComponent('reports'))
        ->callAction(TestAction::make('orderFiles')->schemaComponent('reports'), data: [
            'files' => [
                ['key' => $second->uuid, 'name' => 'rapport-2025.pdf'],
                ['key' => 'forged-key', 'name' => 'forged.pdf'],
                ['key' => $first->uuid, 'name' => 'rapport-2024.pdf'],
            ],
        ])
        ->assertHasNoActionErrors()
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($section->fresh()?->getMedia('reports')->pluck('uuid')->all())->toBe([$second->uuid, $first->uuid])
        ->and(SectionForm::orderedFileState(['a' => 'a', 'b' => 'b', 'c' => 'c'], [['key' => 'c'], ['key' => 'x'], 'junk', ['key' => 'a']]))
        ->toBe(['c' => 'c', 'a' => 'a', 'b' => 'b']);
});

it('adds the eyebrow to the generic fields only when the type form does not edit it', function (): void {
    $withoutTypeForm = SectionsRelationManager::formComponents(null);

    expect(SectionsRelationManager::definesPath($withoutTypeForm, 'content.eyebrow'))->toBeTrue();

    foreach (SectionType::cases() as $type) {
        $paths = fieldPaths(SectionsRelationManager::formComponents(sectionOfType($type)));

        expect(count(array_filter($paths, fn (string $path): bool => $path === 'content.eyebrow.ar')))->toBe(1, $type->value);
    }
});
