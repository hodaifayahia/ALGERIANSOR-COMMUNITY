<?php

namespace App\Support\PublicSite\Stats\Providers;

use App\Enums\Locale;
use App\Enums\ShowcaseDataset;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Carbon\CarbonImmutable;

/**
 * Showcase numbers of the demo environments (contract §6.2, P3-D): sums and counts over the FICTIONAL datasets of
 * database/data/showcase. Every method returns null (or an empty series) outside the showcase environments, so
 * production never shows them; StatsSnapshot marks them `showcase` and the sections badge them.
 */
final class ShowcaseStatistics
{
    public function __construct(private readonly ShowcaseRepository $showcase) {}

    public function partners(): ?int
    {
        return $this->count(ShowcaseDataset::Partners);
    }

    public function verifiedHours(): ?int
    {
        return $this->sum(ShowcaseDataset::Initiatives, 'verified_hours');
    }

    public function initiativesCompleted(): ?int
    {
        $items = $this->showcase->items(ShowcaseDataset::Initiatives);

        return $items === [] ? null : count(array_filter($items, fn (array $item): bool => ($item['status'] ?? null) === 'completed'));
    }

    public function beneficiaries(): ?int
    {
        return $this->sum(ShowcaseDataset::Initiatives, 'beneficiaries');
    }

    public function projectsIncubated(): ?int
    {
        return $this->count(ShowcaseDataset::Projects);
    }

    /**
     * Verified hours of the showcase initiatives by start month over the last twelve months (oldest first, months
     * without hours included), labelled in every locale.
     *
     * @return list<array{key: string, labels: array<string, string>, value: int}>
     */
    public function hoursPerMonth(): array
    {
        $items = $this->showcase->items(ShowcaseDataset::Initiatives);

        if ($items === []) {
            return [];
        }

        $now = CarbonImmutable::now(ShowcaseRepository::TIMEZONE);
        $months = [];

        for ($offset = 11; $offset >= 0; $offset--) {
            $month = $now->startOfMonth()->subMonthsNoOverflow($offset);
            $labels = [];

            foreach (Locale::cases() as $locale) {
                $labels[$locale->value] = $month->locale($locale->carbonLocale())->translatedFormat('M Y');
            }

            $months[$month->format('Y-m')] = ['key' => $month->format('Y-m'), 'labels' => $labels, 'value' => 0];
        }

        foreach ($items as $item) {
            $hours = (int) ($item['verified_hours'] ?? 0);
            $offset = $item['starts_in_days'] ?? null;

            if ($hours < 1 || ! is_int($offset)) {
                continue;
            }

            $key = ShowcaseRepository::dateFromOffset($offset)->format('Y-m');

            if (isset($months[$key])) {
                $months[$key]['value'] += $hours;
            }
        }

        return array_values($months);
    }

    /**
     * Showcase initiatives per Sustainable Development Goal (causes of database/data/causes.json that carry an SDG
     * number; local causes are left out), labelled with the goal's short name in every locale, in goal order.
     *
     * @return list<array{key: string, labels: array<string, string>, value: int}>
     */
    public function initiativesPerSdg(): array
    {
        $items = $this->showcase->items(ShowcaseDataset::Initiatives);

        if ($items === []) {
            return [];
        }

        $goals = $this->sustainableDevelopmentGoals();
        $counts = [];

        foreach ($items as $item) {
            $cause = $item['cause'] ?? null;

            if (is_string($cause) && isset($goals[$cause])) {
                $counts[$cause] = ($counts[$cause] ?? 0) + 1;
            }
        }

        $series = [];

        foreach ($goals as $slug => $goal) {
            if (isset($counts[$slug])) {
                $series[] = ['key' => 'sdg-'.$goal['number'], 'labels' => $goal['labels'], 'value' => $counts[$slug]];
            }
        }

        return $series;
    }

    /**
     * @return array<string, array{number: int, labels: array<string, string>}> keyed by cause slug, in goal order
     */
    private function sustainableDevelopmentGoals(): array
    {
        $path = database_path('data/causes.json');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $goals = [];

        foreach (is_array($data) && is_array($data['sdgs'] ?? null) ? $data['sdgs'] : [] as $goal) {
            if (! is_array($goal) || ! is_string($goal['slug'] ?? null) || ! is_int($goal['number'] ?? null)) {
                continue;
            }

            $labels = [];

            foreach (Locale::cases() as $locale) {
                $label = $goal['short_name'][$locale->value] ?? $goal['name'][$locale->value] ?? $goal['slug'];
                $labels[$locale->value] = is_string($label) ? $label : $goal['slug'];
            }

            $goals[$goal['slug']] = ['number' => $goal['number'], 'labels' => $labels];
        }

        uasort($goals, fn (array $a, array $b): int => $a['number'] <=> $b['number']);

        return $goals;
    }

    private function count(ShowcaseDataset $dataset): ?int
    {
        $items = $this->showcase->items($dataset);

        return $items === [] ? null : count($items);
    }

    private function sum(ShowcaseDataset $dataset, string $field): ?int
    {
        $items = $this->showcase->items($dataset);

        return $items === [] ? null : (int) array_sum(array_map(fn (array $item): int => (int) ($item[$field] ?? 0), $items));
    }
}
