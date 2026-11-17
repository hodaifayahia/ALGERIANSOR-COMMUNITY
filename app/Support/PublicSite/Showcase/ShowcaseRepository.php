<?php

namespace App\Support\PublicSite\Showcase;

use App\Enums\ShowcaseDataset;
use App\Support\PublicSite\PublicSiteMode;
use Carbon\CarbonImmutable;

/**
 * FICTIONAL demo content of database/data/showcase/*.json (contract P3-D, owner decision 0.3.3), read at runtime and
 * never inserted into module tables. Empty outside the showcase environments (local, demo), so production never
 * shows it; presenters badge it (`source: showcase`) and never mark it up as JSON-LD.
 *
 * Dates are relative to today (`*_days_ago`, `starts_in_days`…): convert them with dateFromOffset(). Bound as a
 * scoped instance: the per-request memo below is reset between requests (Octane-safe, no static state).
 */
final class ShowcaseRepository
{
    public const string TIMEZONE = 'Africa/Algiers';

    /**
     * Enum-like vocabulary of the datasets (dataset => field => allowed values). Presenters map these values with
     * private methods (never `tryFrom` on raw JSON); a Core test asserts every dataset uses only these values.
     *
     * @var array<string, array<string, list<string>>>
     */
    public const array ENUM_FIELDS = [
        'media-mentions' => [
            'outlet_type' => ['tv', 'radio', 'press', 'web'],
        ],
        'partners' => [
            'tier' => ['strategic', 'partner', 'supporter'],
            'type' => ['association', 'company', 'cooperative', 'media', 'public_body', 'training'],
        ],
        'testimonials' => [
            'role' => ['student', 'teacher', 'partner', 'alumni'],
        ],
        'initiatives' => [
            'status' => ['open', 'ongoing', 'completed'],
            'image' => self::IMAGE_KEYS,
        ],
        'events' => [
            'category' => ['competition', 'conference', 'exhibition', 'training', 'volunteering', 'workshop'],
            'image' => self::IMAGE_KEYS,
        ],
        'agreements' => [
            'status' => ['active', 'renewal_due'],
        ],
        'news' => [
            'category' => ['campus', 'events', 'initiatives', 'partnerships', 'research', 'students'],
            'image' => self::IMAGE_KEYS,
        ],
        'projects' => [
            'stage' => ['idea', 'pilot', 'prototype', 'scaling'],
            'image' => self::IMAGE_KEYS,
        ],
        'impact-stories' => [
            'image' => self::IMAGE_KEYS,
        ],
    ];

    /**
     * Suffixes of the `placeholder.*` site images that showcase items reference in their `image` field.
     *
     * @var list<string>
     */
    public const array IMAGE_KEYS = [
        'palms', 'water', 'heritage', 'desert', 'digital', 'solidarity', 'education', 'health', 'environment',
        'culture', 'sport', 'entrepreneurship', 'conference', 'workshop', 'media', 'energy',
    ];

    /**
     * @var array<string, list<array<string, mixed>>>
     */
    private array $loaded = [];

    /**
     * Items of a dataset; empty when showcase is disabled in this environment or the file is missing.
     *
     * @return list<array<string, mixed>>
     */
    public function items(ShowcaseDataset $dataset): array
    {
        if (! PublicSiteMode::showcaseEnabled()) {
            return [];
        }

        return $this->loaded[$dataset->value] ??= self::read($dataset);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(ShowcaseDataset $dataset, string $slug): ?array
    {
        foreach ($this->items($dataset) as $item) {
            if (($item['slug'] ?? null) === $slug) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Today at 09:00 (Algiers time) moved by a number of days (negative = in the past).
     */
    public static function dateFromOffset(int $days): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->setTime(9, 0)->addDays($days);
    }

    public static function path(ShowcaseDataset $dataset): string
    {
        return database_path("data/showcase/{$dataset->value}.json");
    }

    /**
     * Raw items of a dataset file, whatever the environment (used by tests of the vocabulary).
     *
     * @return list<array<string, mixed>>
     */
    public static function read(ShowcaseDataset $dataset): array
    {
        $path = self::path($dataset);

        if (! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);
        $items = is_array($data) ? ($data['items'] ?? (array_is_list($data) ? $data : [])) : [];

        return array_values(array_filter(is_array($items) ? $items : [], is_array(...)));
    }
}
