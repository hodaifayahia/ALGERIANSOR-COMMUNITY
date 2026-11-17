<?php

namespace Database\Factories;

use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Institution;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Space>
 */
class SpaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: string} $space */
        $space = fake()->randomElement([
            ['المسؤولية الاجتماعية في الجامعة', 'فضاء لتبادل الأفكار حول مبادرات المسؤولية الاجتماعية داخل الحرم الجامعي.'],
            ['التطوع في غرداية', 'نتعرّف هنا على فرص التطوع في ولاية غرداية ونتقاسم التجارب.'],
            ['البيئة والتنمية المستدامة', 'نقاشات حول حماية الواحات وترشيد المياه والطاقات المتجددة.'],
            ['ريادة الأعمال الاجتماعية', 'أفكار مشاريع ذات أثر اجتماعي ونصائح لإطلاقها.'],
            ['نادي القراءة', 'نقترح كتابًا كل شهر ونتناقش حوله معًا.'],
        ]);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'kind' => SpaceKind::Community,
            'access' => SpaceAccess::Open,
            'name' => $space[0],
            'description' => $space[1],
            'rules' => 'الاحترام المتبادل، والابتعاد عن الإساءة، والتحقق من المعلومات قبل نشرها.',
            'created_by' => null,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes): array => ['access' => SpaceAccess::Open]);
    }

    public function request(): static
    {
        return $this->state(fn (array $attributes): array => ['access' => SpaceAccess::Request]);
    }

    public function invite(): static
    {
        return $this->state(fn (array $attributes): array => ['access' => SpaceAccess::Invite]);
    }

    /**
     * A club (membership on request by default).
     */
    public function club(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => SpaceKind::Club,
            'access' => SpaceAccess::Request,
            'name' => 'نادي '.fake()->randomElement(['العلوم', 'الإعلام', 'البيئة', 'الروبوتيك', 'المسرح']),
        ]);
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => $institution->getKey()]);
    }

    /**
     * The user creates the space and owns it (an active owner membership is added after creation).
     */
    public function ownedBy(User $owner): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_by' => $owner->getKey(),
            'institution_id' => $owner->institution_id ?? Institution::primaryId(),
        ])->afterCreating(function (Space $space) use ($owner): void {
            SpaceMember::query()->create([
                'space_id' => $space->getKey(),
                'user_id' => $owner->getKey(),
                'role' => SpaceRole::Owner,
                'status' => SpaceMemberStatus::Active,
                'joined_at' => now(),
            ]);
        });
    }
}
