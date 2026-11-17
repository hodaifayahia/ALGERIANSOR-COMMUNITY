<?php

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Enums\AppReleaseStatus;
use App\Enums\ContactCategory;
use App\Enums\ContactMessageStatus;
use App\Enums\ConversionEventType;
use App\Enums\FaqCategory;
use App\Enums\HeroExperimentMode;
use App\Enums\LegalPageKey;
use App\Enums\MediaMentionKind;
use App\Enums\NewsletterSubscriptionStatus;
use App\Enums\PublicChart;
use App\Enums\PublicMetric;
use App\Enums\PublicPageKey;
use App\Enums\SectionEmptyBehaviour;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Enums\ShowcaseDataset;
use App\Enums\TeamGroup;
use App\Enums\TestimonialAudience;
use App\Enums\TestimonialStatus;
use App\Support\PublicSite\IconCatalog;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Facades\Lang;

/*
 * Labels of the Phase 3 enums (contract §2.1, §11.1): translated in ar, fr and en under enums.<snake(class)>.<value>.
 */

dataset('phase 3 labelled enums', [
    PublicPageKey::class,
    LegalPageKey::class,
    SectionType::class,
    SectionEmptyBehaviour::class,
    SectionSource::class,
    FaqCategory::class,
    TestimonialAudience::class,
    TestimonialStatus::class,
    TeamGroup::class,
    MediaMentionKind::class,
    AgreementStatus::class,
    AgreementType::class,
    AppReleaseStatus::class,
    ContactCategory::class,
    ContactMessageStatus::class,
    NewsletterSubscriptionStatus::class,
    PublicMetric::class,
    PublicChart::class,
    ConversionEventType::class,
    HeroExperimentMode::class,
]);

test('every case is labelled in Arabic, French and English', function (string $enum): void {
    /** @var class-string<BackedEnum&HasLabel> $enum */
    expect(is_subclass_of($enum, HasLabel::class))->toBeTrue();

    foreach (['ar', 'fr', 'en'] as $locale) {
        app()->setLocale($locale);

        foreach ($enum::cases() as $case) {
            $key = 'enums.'.$enum::translationGroup().'.'.$case->value;

            expect(Lang::has($key, $locale, false))->toBeTrue("{$locale}: {$key}")
                ->and(trim((string) $case->getLabel()))->not->toBe('');
        }
    }
})->with('phase 3 labelled enums');

test('the enum label groups have no stale values', function (string $enum): void {
    foreach (['ar', 'fr', 'en'] as $locale) {
        $labels = (require lang_path("{$locale}/enums.php"))[$enum::translationGroup()] ?? [];

        expect(array_keys($labels))->toEqualCanonicalizing($enum::values());
    }
})->with('phase 3 labelled enums');

test('metric and chart labels are the owner-approved landing copy', function (): void {
    $copy = json_decode((string) file_get_contents(database_path('data/landing/landing-copy.json')), true);

    foreach (['ar', 'fr', 'en'] as $locale) {
        app()->setLocale($locale);

        foreach (PublicMetric::cases() as $metric) {
            expect($metric->getLabel())->toBe($copy['impact']['counters'][$metric->value][$locale]);
        }

        foreach (PublicChart::cases() as $chart) {
            expect($chart->getLabel())->toBe($copy['impact']['charts'][$chart->value][$locale]);
        }
    }
});

test('the showcase datasets are the committed JSON files and carry no label', function (): void {
    expect(is_subclass_of(ShowcaseDataset::class, HasLabel::class))->toBeFalse();

    foreach (ShowcaseDataset::cases() as $dataset) {
        expect($dataset->path())->toBeFile()
            ->and(json_decode((string) file_get_contents($dataset->path()), true))->toBeArray();
    }
});

test('media mention icons are in the icon catalogue', function (): void {
    foreach (MediaMentionKind::cases() as $kind) {
        expect(IconCatalog::NAMES)->toContain($kind->icon());
    }
});
