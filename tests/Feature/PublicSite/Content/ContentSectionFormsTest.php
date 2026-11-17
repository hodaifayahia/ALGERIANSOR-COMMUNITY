<?php

use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Support\PublicSite\Sections\SectionRegistry;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Section forms of the content library types (contract §9.3, P3-B): found by convention, every state path under
 * `content.` or `options.`, and the option lists match the enums the presenters read.
 */

dataset('content section types', [
    'testimonials' => [SectionType::Testimonials],
    'partners' => [SectionType::Partners],
    'team' => [SectionType::Team],
    'media mentions' => [SectionType::MediaMentions],
    'faq' => [SectionType::Faq],
]);

it('is found by convention with its presenter', function (SectionType $type): void {
    $registry = app(SectionRegistry::class);

    expect($registry->formFor($type))->toBe($type->formClass())
        ->and($registry->presenterFor($type))->toBeInstanceOf($type->presenterClass());
})->with('content section types');

it('builds fields whose state paths start with content. or options.', function (SectionType $type): void {
    /** @var class-string<SectionForm> $form */
    $form = $type->formClass();
    $paths = ContentFixtures::formPaths($form::components());

    expect($paths)->toContain('content.eyebrow.ar');

    foreach ($paths as $path) {
        expect(str_starts_with($path, 'content.') || str_starts_with($path, 'options.'))->toBeTrue("{$type->value}: {$path}");
    }
})->with('content section types');

it('offers the enum values the presenters read', function (SectionType $type, string $option, array $values): void {
    /** @var class-string<SectionForm> $form */
    $form = $type->formClass();

    $field = collect($form::components())
        ->first(fn (object $component): bool => $component instanceof Field && $component->getName() === "options.{$option}");

    expect($field)->toBeInstanceOf(CheckboxList::class)
        ->and(array_keys($field->getOptions()))->toBe($values);
})->with([
    'audiences' => [SectionType::Testimonials, 'audiences', ['student', 'teacher', 'partner', 'alumni']],
    'tiers' => [SectionType::Partners, 'tiers', ['strategic', 'supporting', 'media']],
    'groups' => [SectionType::Team, 'groups', ['community', 'university']],
    'categories' => [SectionType::Faq, 'categories', ['general', 'students', 'teachers', 'partners', 'app', 'privacy']],
]);
