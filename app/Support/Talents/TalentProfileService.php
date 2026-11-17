<?php

namespace App\Support\Talents;

use App\Enums\TalentCategory;
use App\Enums\TalentVisibility;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Writes of talent profiles (Phase 8 contract §6, ADR P8-B): the student's own profile (created on first save) and the
 * administrators' hide/show. Inputs are normalised again here whatever the form validated: categories limited to
 * TalentCategory values, skills trimmed, de-duplicated and capped, links kept only when `https`. Choosing `public`
 * requires the consent; leaving `public` withdraws it.
 */
final class TalentProfileService
{
    public const string EVENT_HIDDEN = 'talent_hidden';

    /**
     * Creates or updates the actor's own profile.
     *
     * @param  array<string, mixed>  $data  headline, bio, categories, skills, links, is_open_to_opportunities, visibility, public_consent
     */
    public function save(User $actor, array $data): TalentProfile
    {
        return DB::transaction(function () use ($actor, $data): TalentProfile {
            $profile = TalentProfile::withoutInstitutionScope()
                ->withTrashed()
                ->where('user_id', $actor->getKey())
                ->lockForUpdate()
                ->first();

            if ($profile === null) {
                Gate::forUser($actor)->authorize('create', TalentProfile::class);
                $profile = new TalentProfile([
                    'user_id' => $actor->getKey(),
                    'institution_id' => $actor->institution_id,
                ]);
            } else {
                if ($profile->trashed()) {
                    throw TalentsException::because('not_allowed');
                }

                Gate::forUser($actor)->authorize('update', $profile);
            }

            $visibility = $data['visibility'] instanceof TalentVisibility
                ? $data['visibility']
                : (TalentVisibility::tryFrom((string) ($data['visibility'] ?? '')) ?? TalentVisibility::Institution);

            $consentAt = null;

            if ($visibility === TalentVisibility::Public) {
                if (! (bool) ($data['public_consent'] ?? false)) {
                    throw TalentsException::because('consent_required');
                }

                $consentAt = $profile->public_consent_at ?? now();
            }

            $headline = Str::limit(trim((string) ($data['headline'] ?? '')), (int) config('asr.talents.headline_max', 120), '');
            $bio = trim((string) ($data['bio'] ?? ''));

            $profile->fill([
                'headline' => $headline !== '' ? $headline : null,
                'bio' => $bio !== '' ? Str::limit($bio, (int) config('asr.talents.bio_max', 2000), '') : null,
                'categories' => self::categories($data['categories'] ?? []),
                'skills' => self::skills($data['skills'] ?? []),
                'links' => self::links($data['links'] ?? []),
                'is_open_to_opportunities' => (bool) ($data['is_open_to_opportunities'] ?? false),
                'visibility' => $visibility,
                'public_consent_at' => $consentAt,
            ])->save();

            return $profile;
        });
    }

    /**
     * Hides a profile from the directories and the public page, or shows it again (activity logged).
     */
    public function hide(User $actor, TalentProfile $profile, bool $hidden): void
    {
        Gate::forUser($actor)->authorize('hide', $profile);

        DB::transaction(function () use ($actor, $profile, $hidden): void {
            $profile->forceFill([
                'hidden_at' => $hidden ? now() : null,
                'hidden_by' => $hidden ? $actor->getKey() : null,
            ])->save();

            activity()
                ->performedOn($profile)
                ->causedBy($actor)
                ->event(self::EVENT_HIDDEN)
                ->withProperties(['hidden' => $hidden])
                ->log(self::EVENT_HIDDEN);
        });
    }

    /**
     * @return list<string>
     */
    public static function categories(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $categories = [];

        foreach ($values as $value) {
            $case = $value instanceof TalentCategory ? $value : (is_string($value) ? TalentCategory::tryFrom($value) : null);

            if ($case !== null) {
                $categories[$case->value] = $case->value;
            }
        }

        return array_values($categories);
    }

    /**
     * @return list<string>
     */
    public static function skills(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $skills = [];

        foreach ($values as $value) {
            $skill = Str::limit(trim(strip_tags((string) (is_scalar($value) ? $value : ''))), (int) config('asr.talents.skill_max', 40), '');

            if ($skill !== '') {
                $skills[mb_strtolower($skill)] ??= $skill;
            }
        }

        return array_slice(array_values($skills), 0, (int) config('asr.talents.skills_max', 15));
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    public static function links(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $links = [];

        foreach ($values as $value) {
            if (! is_array($value)) {
                continue;
            }

            $url = trim((string) ($value['url'] ?? ''));
            $label = Str::limit(trim(strip_tags((string) ($value['label'] ?? ''))), (int) config('asr.talents.link_label_max', 60), '');

            if (! self::isHttpsUrl($url) || mb_strlen($url) > (int) config('asr.talents.link_url_max', 255)) {
                continue;
            }

            $links[] = ['label' => $label !== '' ? $label : (string) parse_url($url, PHP_URL_HOST), 'url' => $url];
        }

        return array_slice($links, 0, (int) config('asr.talents.links_max', 5));
    }

    public static function isHttpsUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
            && (string) parse_url($url, PHP_URL_HOST) !== '';
    }
}
