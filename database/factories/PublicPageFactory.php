<?php

namespace Database\Factories;

use App\Enums\PublicPageKey;
use App\Models\PublicPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * Default state: the first PublicPageKey without a row (keys are unique), indexable, without meta.
 *
 * @extends Factory<PublicPage>
 */
class PublicPageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fn (): PublicPageKey => $this->unusedKey(),
            'meta_title' => null,
            'meta_description' => null,
            'is_indexable' => true,
            'updated_by' => null,
        ];
    }

    public function forKey(PublicPageKey $key): static
    {
        return $this->state(fn (array $attributes): array => [
            'key' => $key,
        ]);
    }

    public function notIndexable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_indexable' => false,
        ]);
    }

    protected function unusedKey(): PublicPageKey
    {
        $used = PublicPage::query()->pluck('key')->map(
            static fn (PublicPageKey|string $key): string => $key instanceof PublicPageKey ? $key->value : $key,
        )->all();

        foreach (PublicPageKey::cases() as $key) {
            if (! in_array($key->value, $used, true)) {
                return $key;
            }
        }

        throw new LogicException('Every PublicPageKey already has a page: use PublicPage::for($key) instead.');
    }
}
