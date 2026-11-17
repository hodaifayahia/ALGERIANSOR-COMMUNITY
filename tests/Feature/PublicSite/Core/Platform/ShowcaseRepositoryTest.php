<?php

use App\Enums\ShowcaseDataset;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Carbon\CarbonImmutable;

/*
 * Showcase datasets (contract P3-D, §2.1): runtime JSON, only in the showcase environments; the enum-like vocabulary of
 * every dataset is declared in ShowcaseRepository::ENUM_FIELDS.
 */

it('returns nothing outside the showcase environments', function (): void {
    expect(app()->environment())->toBe('testing')
        ->and(app(ShowcaseRepository::class)->items(ShowcaseDataset::Events))->toBe([]);
});

it('reads the datasets in the showcase environments', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);

    $repository = new ShowcaseRepository;
    $events = $repository->items(ShowcaseDataset::Events);

    expect($events)->not->toBeEmpty()
        ->and($repository->find(ShowcaseDataset::Events, (string) $events[0]['slug']))->toBe($events[0])
        ->and($repository->find(ShowcaseDataset::Events, 'missing'))->toBeNull();
})->with(['local', 'demo']);

it('has a file for every dataset', function (ShowcaseDataset $dataset): void {
    expect(ShowcaseRepository::read($dataset))->not->toBeEmpty();
})->with(ShowcaseDataset::cases());

it('turns day offsets into dates relative to today, at 09:00 in Algiers', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-18 15:30', 'Africa/Algiers'));

    expect(ShowcaseRepository::dateFromOffset(-3)->format('Y-m-d H:i'))->toBe('2026-11-15 09:00')
        ->and(ShowcaseRepository::dateFromOffset(10)->format('Y-m-d H:i e'))->toBe('2026-11-28 09:00 Africa/Algiers');

    CarbonImmutable::setTestNow();
});

it('uses only the declared vocabulary in every dataset', function (): void {
    $problems = [];

    foreach (ShowcaseRepository::ENUM_FIELDS as $dataset => $fields) {
        $items = ShowcaseRepository::read(ShowcaseDataset::from($dataset));

        foreach ($items as $item) {
            foreach ($fields as $field => $allowed) {
                $value = $item[$field] ?? null;

                if ($value !== null && ! in_array($value, $allowed, true)) {
                    $problems[] = "{$dataset}.{$field}: ".json_encode($value);
                }
            }
        }
    }

    expect($problems)->toBe([]);
});

it('declares the vocabulary the presenters map', function (): void {
    expect(ShowcaseRepository::ENUM_FIELDS['media-mentions']['outlet_type'])->toBe(['tv', 'radio', 'press', 'web'])
        ->and(ShowcaseRepository::ENUM_FIELDS['partners']['tier'])->toBe(['strategic', 'partner', 'supporter']);
});
