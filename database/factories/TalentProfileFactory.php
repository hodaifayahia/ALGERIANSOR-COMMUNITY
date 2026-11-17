<?php

namespace Database\Factories;

use App\Enums\TalentCategory;
use App\Enums\TalentVisibility;
use App\Models\Institution;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass a student with forUser() (default: a new student of the primary institution); visibility `institution`.
 *
 * @extends Factory<TalentProfile>
 */
class TalentProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: list<TalentCategory>, 2: list<string>} $talent */
        $talent = fake()->randomElement([
            ['مصمّمة جرافيك ومطوّرة واجهات', [TalentCategory::Design, TalentCategory::Programming], ['Figma', 'Vue.js', 'تصميم الهويات']],
            ['مصوّر ومونتير فيديو', [TalentCategory::Media], ['التصوير الفوتوغرافي', 'المونتاج', 'Premiere Pro']],
            ['كاتب محتوى ومترجم', [TalentCategory::Writing, TalentCategory::Languages], ['التحرير الصحفي', 'الترجمة إلى الفرنسية', 'التدقيق اللغوي']],
            ['مطوّر تطبيقات ويب', [TalentCategory::Programming], ['Laravel', 'PHP', 'قواعد البيانات']],
        ]);

        return [
            'user_id' => User::factory()->student(),
            'institution_id' => fn (array $attributes): int => self::institutionOf($attributes['user_id']),
            'headline' => $talent[0],
            'bio' => 'طالب شغوف بالعمل التطوعي والمشاريع المجتمعية، أبحث عن فرص لتطوير مهاراتي وخدمة مجتمعي.',
            'categories' => array_map(fn (TalentCategory $category): string => $category->value, $talent[1]),
            'skills' => $talent[2],
            'links' => [['label' => 'معرض الأعمال', 'url' => 'https://example.org/portfolio']],
            'is_open_to_opportunities' => false,
            'visibility' => TalentVisibility::Institution,
            'public_consent_at' => null,
            'hidden_at' => null,
            'hidden_by' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->getKey(),
            'institution_id' => $user->institution_id ?? Institution::primaryId(),
        ]);
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => TalentVisibility::Public,
            'public_consent_at' => now(),
            'is_open_to_opportunities' => true,
        ]);
    }

    public function partners(): static
    {
        return $this->state(fn (array $attributes): array => ['visibility' => TalentVisibility::Partners]);
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes): array => ['visibility' => TalentVisibility::Private]);
    }

    public function hidden(?User $by = null): static
    {
        return $this->state(fn (array $attributes): array => ['hidden_at' => now(), 'hidden_by' => $by?->getKey()]);
    }

    private static function institutionOf(mixed $userId): int
    {
        /** The owner may belong to any institution: read it unscoped. */
        $institutionId = User::withoutInstitutionScope()->whereKey($userId)->value('institution_id');

        return is_numeric($institutionId) ? (int) $institutionId : Institution::primaryId();
    }
}
