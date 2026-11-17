<?php

use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Sections\ContactDetailsSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\ContactFormSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\GenericSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\NewsletterSignupSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\NewsSocialSectionForm;
use App\Support\PublicSite\Sections\Presenters\ContactDetailsPresenter;
use App\Support\PublicSite\Sections\Presenters\ContactFormPresenter;
use App\Support\PublicSite\Sections\Presenters\NewsletterSignupPresenter;
use App\Support\PublicSite\Sections\Presenters\NewsSocialPresenter;
use App\Support\PublicSite\Sections\Presenters\PartnerApplicationFormPresenter;
use App\Support\PublicSite\Sections\SectionRegistry;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;

/*
 * Convention P3-B for the engagement types (Phase 3 contract §3.2, §9.3): each type finds its presenter and form by
 * name, and every form field writes under `content.` or `options.`.
 */

/**
 * The names of the fields of a form (nested fieldsets included).
 *
 * @param  array<Component|Field>  $components
 * @return list<string>
 */
function engagementFieldPaths(array $components): array
{
    $paths = [];

    foreach ($components as $component) {
        if ($component instanceof Field) {
            $paths[] = $component->getName();

            continue;
        }

        $paths = [...$paths, ...engagementFieldPaths((array) $component->getDefaultChildComponents())];
    }

    return $paths;
}

it('finds the presenter and the form of each engagement type by convention', function (SectionType $type, string $presenter, string $form): void {
    $registry = app(SectionRegistry::class);

    expect($registry->presenterFor($type))->toBeInstanceOf($presenter)
        ->and($registry->formFor($type))->toBe($form);
})->with([
    [SectionType::ContactForm, ContactFormPresenter::class, ContactFormSectionForm::class],
    [SectionType::ContactDetails, ContactDetailsPresenter::class, ContactDetailsSectionForm::class],
    [SectionType::NewsSocial, NewsSocialPresenter::class, NewsSocialSectionForm::class],
    [SectionType::NewsletterSignup, NewsletterSignupPresenter::class, NewsletterSignupSectionForm::class],
    [SectionType::PartnerApplicationForm, PartnerApplicationFormPresenter::class, GenericSectionForm::class],
]);

it('writes every field of the engagement forms under content or options', function (string $form): void {
    $paths = engagementFieldPaths($form::components());

    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path) {
        expect(str_starts_with($path, 'content.') || str_starts_with($path, 'options.'))->toBeTrue("{$form}: {$path}");
    }
})->with([
    ContactFormSectionForm::class,
    ContactDetailsSectionForm::class,
    NewsSocialSectionForm::class,
    NewsletterSignupSectionForm::class,
]);
