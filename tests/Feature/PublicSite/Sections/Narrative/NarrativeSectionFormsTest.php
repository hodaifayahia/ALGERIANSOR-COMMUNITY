<?php

use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Sections\HeroSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Support\PublicSite\Sections\SectionRegistry;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/*
 * The admin forms of the narrative section types (contract §9.3): found by convention, every state path under
 * `content.` or `options.` (media uploads excepted: they save into the section's media collections), link fields
 * refuse unsafe URLs.
 */

/**
 * @return list<SectionType>
 */
function narrativeTypes(): array
{
    return [
        SectionType::Hero, SectionType::WhoWeAre, SectionType::Partnership, SectionType::FeatureTour,
        SectionType::Audiences, SectionType::HowItWorks, SectionType::LiveImpact, SectionType::FeaturedNow,
        SectionType::AppShowcase, SectionType::FinalCta, SectionType::ValuesBlock, SectionType::Pillars,
        SectionType::PageHero, SectionType::UseCases, SectionType::Benefits, SectionType::RichText,
    ];
}

/**
 * Top-level state paths of a form: field names, and those of the fields inside layout components.
 *
 * @param  array<int, mixed>  $components
 * @return list<string>
 */
function narrativeFormPaths(array $components): array
{
    $paths = [];

    foreach ($components as $component) {
        if ($component instanceof SpatieMediaLibraryFileUpload) {
            continue;
        }

        if ($component instanceof Field) {
            $paths[] = $component->getName();

            continue;
        }

        if ($component instanceof Component) {
            $children = $component->getDefaultChildComponents();
            $paths = [...$paths, ...narrativeFormPaths(is_array($children) ? $children : [])];
        }
    }

    return $paths;
}

it('resolves the presenter and the form of every narrative type by convention', function (SectionType $type): void {
    $registry = app(SectionRegistry::class);

    expect($registry->presenterFor($type))->toBeInstanceOf($type->presenterClass())
        ->and($registry->formFor($type))->toBe($type->formClass());
})->with(fn (): array => narrativeTypes());

it('builds form fields whose state paths start with content. or options.', function (SectionType $type): void {
    /** @var class-string<SectionForm> $form */
    $form = $type->formClass();
    $paths = narrativeFormPaths($form::components());

    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path) {
        expect(str_starts_with($path, 'content.') || str_starts_with($path, 'options.'))
            ->toBeTrue("{$type->value}: {$path}");
    }
})->with(fn (): array => narrativeTypes());

it('offers the hero media uploads without SVG', function (): void {
    $uploads = collect(HeroSectionForm::components())
        ->flatMap(fn (object $component): array => $component instanceof Component && ! $component instanceof Field
            ? (array) $component->getDefaultChildComponents()
            : [$component])
        ->filter(fn (object $component): bool => $component instanceof SpatieMediaLibraryFileUpload)
        ->mapWithKeys(fn (SpatieMediaLibraryFileUpload $upload): array => [$upload->getName() => $upload->getAcceptedFileTypes()]);

    expect($uploads->keys()->all())->toBe(['poster', 'video', 'captions', 'images'])
        ->and($uploads->flatten()->filter(fn (string $mime): bool => str_contains($mime, 'svg'))->all())->toBe([]);
});

it('refuses a javascript link in a section link field', function (): void {
    $field = SectionForm::href('content.primary_href', 'Link');
    $rule = collect($field->getValidationRules())->first(fn (mixed $rule): bool => $rule instanceof Closure);
    $messages = [];

    $rule('content.primary_href', 'javascript:alert(1)', function (string $message) use (&$messages): void {
        $messages[] = $message;
    });
    $rule('content.primary_href', '/for-students#apply', function (string $message) use (&$messages): void {
        $messages[] = $message;
    });

    expect($field)->toBeInstanceOf(TextInput::class)
        ->and($messages)->toBe([__('website.errors.unsafe_url')]);
});
