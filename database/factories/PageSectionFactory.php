<?php

namespace Database\Factories;

use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\PageSection;
use App\Models\PublicPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Default state: a visible rich_text section (the only repeatable type) on the home page (created when missing).
 *
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_page_id' => fn (): int => (int) (PublicPage::query()->where('key', PublicPageKey::Home->value)->value('id')
                ?? PublicPage::factory()->forKey(PublicPageKey::Home)->create()->getKey()),
            'type' => SectionType::RichText,
            'anchor' => SectionType::RichText->defaultAnchor().'-'.Str::lower(Str::random(8)),
            'sort_order' => fake()->numberBetween(1, 50),
            'is_visible' => true,
            'heading' => ['ar' => 'عنوان تجريبي', 'fr' => 'Titre de test', 'en' => 'Test heading'],
            'intro' => null,
            'seo_summary' => null,
            'content' => [
                'body' => ['ar' => 'نص تجريبي.', 'fr' => 'Texte de test.', 'en' => 'Test text.'],
            ],
            'options' => null,
            'empty_behaviour' => SectionType::RichText->defaultEmptyBehaviour(),
            'updated_by' => null,
        ];
    }

    /**
     * A section of the given type with its default anchor, empty behaviour and (pinned types) sort order 0.
     */
    public function forType(SectionType $type): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => $type,
            'anchor' => $type->isRepeatable()
                ? $type->defaultAnchor().'-'.Str::lower(Str::random(8))
                : $type->defaultAnchor(),
            'empty_behaviour' => $type->defaultEmptyBehaviour(),
            'sort_order' => $type->isPinned() ? 0 : $attributes['sort_order'],
            'content' => [],
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_visible' => false,
        ]);
    }
}
