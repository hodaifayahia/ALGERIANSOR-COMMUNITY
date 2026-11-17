<?php

namespace App\Support\PublicSite\Stats\Providers;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Models\AppRelease;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Organization;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Builder;

/**
 * Live public numbers of Phase 3 (contract §6.2), computed from the database.
 *
 * A member is a user who is active, not deleted, has a verified e-mail address and a member profile whose type is
 * student, teacher, staff or alumni: partner accounts (no profile) and administrators without a member profile are
 * not members. Queries are unscoped on purpose: public numbers are platform-wide whoever triggers the computation
 * (rule R1, Phase 2 §7 "platform-wide invariants use unscoped queries").
 */
final class MemberStatistics
{
    /**
     * @var list<MemberType>
     */
    public const array MEMBER_TYPES = [MemberType::Student, MemberType::Teacher, MemberType::Staff, MemberType::Alumni];

    public function members(): int
    {
        return $this->membersQuery(self::MEMBER_TYPES)->count();
    }

    public function membersOfType(MemberType $type): int
    {
        return $this->membersQuery([$type])->count();
    }

    /**
     * Public partner organisations (active and public: the same set as the partner logos).
     */
    public function partners(): int
    {
        return Organization::query()->public()->count();
    }

    public function appDownloads(): int
    {
        return (int) AppRelease::query()->sum('download_count');
    }

    /**
     * Members of the primary institution per faculty, with each faculty's label in every locale (faculties without
     * members are left out), in the faculties' display order.
     *
     * @return list<array{key: string, labels: array<string, string>, value: int}>
     */
    public function membersByFaculty(): array
    {
        $institutionId = Institution::primaryId();

        $faculties = Faculty::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->ordered()
            ->get();

        if ($faculties->isEmpty()) {
            return [];
        }

        $counts = UserProfile::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->whereIn('member_type', array_map(fn (MemberType $type): string => $type->value, self::MEMBER_TYPES))
            ->whereIn('faculty_id', $faculties->modelKeys())
            ->whereHas('user', fn (Builder $query): Builder => $this->activeMember($query->withoutGlobalScope(InstitutionScope::class)))
            ->selectRaw('faculty_id, count(*) as total')
            ->groupBy('faculty_id')
            ->pluck('total', 'faculty_id');

        $series = [];

        foreach ($faculties as $faculty) {
            $value = (int) ($counts[$faculty->getKey()] ?? 0);

            if ($value < 1) {
                continue;
            }

            $labels = [];

            foreach (Locale::cases() as $locale) {
                $short = $faculty->getTranslation('short_name', $locale->value, true);
                $name = $faculty->getTranslation('name', $locale->value, true);
                $labels[$locale->value] = is_string($short) && trim($short) !== '' ? $short : (is_string($name) && $name !== '' ? $name : (string) $faculty->code);
            }

            $series[] = ['key' => (string) $faculty->code, 'labels' => $labels, 'value' => $value];
        }

        return $series;
    }

    /**
     * @param  list<MemberType>  $types
     * @return Builder<User>
     */
    protected function membersQuery(array $types): Builder
    {
        /** Platform-wide count: public numbers never depend on the visitor's institution (rule R1). */
        $query = User::withoutInstitutionScope();

        return $this->activeMember($query)->whereHas('profile', fn (Builder $profile): Builder => $profile
            ->withoutGlobalScope(InstitutionScope::class)
            ->whereIn('member_type', array_map(fn (MemberType $type): string => $type->value, $types)));
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function activeMember(Builder $query): Builder
    {
        return $query->where('status', AccountStatus::Active->value)->whereNotNull('email_verified_at');
    }
}
