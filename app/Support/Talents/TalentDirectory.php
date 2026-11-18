<?php

namespace App\Support\Talents;

use App\Enums\TalentCategory;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Reads of the talent directory (Phase 8 contract §6, ADR P8-B): the panel search always starts from
 * TalentProfile::visibleTo() (the only directory query); the public page reads TalentProfile::publicListing() and
 * returns cards without contact data, links or files.
 */
final class TalentDirectory
{
    /**
     * @param  array{q?: string, category?: string, open?: bool}  $filters
     * @return Builder<TalentProfile>
     */
    public function search(User $viewer, array $filters): Builder
    {
        $query = TalentProfile::query()
            ->visibleTo($viewer)
            ->with(['user.profile.faculty', 'institution']);

        $term = trim(str_replace(['%', '_', '\\'], ' ', Str::limit((string) ($filters['q'] ?? ''), 100, '')));

        if ($term !== '') {
            $like = '%'.$term.'%';
            $encoded = '%'.trim((string) json_encode($term), '"').'%';

            $query->where(function (Builder $search) use ($like, $encoded): void {
                $search->where('talent_profiles.headline', 'like', $like)
                    ->orWhereRaw('lower(talent_profiles.skills) like ?', [mb_strtolower($like)])
                    ->orWhereRaw('lower(talent_profiles.skills) like ?', [mb_strtolower($encoded)])
                    ->orWhereHas('user', fn (Builder $user): Builder => $user
                        ->where('name', 'like', $like)
                        ->orWhere('name_ar', 'like', $like));
            });
        }

        $category = TalentCategory::tryFrom((string) ($filters['category'] ?? ''));

        if ($category !== null) {
            $query->whereJsonContains('talent_profiles.categories', $category->value);
        }

        if ((bool) ($filters['open'] ?? false)) {
            $query->where('talent_profiles.is_open_to_opportunities', true);
        }

        return $query
            ->orderByDesc('talent_profiles.is_open_to_opportunities')
            ->orderByDesc('talent_profiles.updated_at')
            ->orderByDesc('talent_profiles.id');
    }

    /**
     * Cards of the public `/talents` page: no e-mail, phone, links or files, never dependent on the viewer.
     *
     * @return list<array<string, mixed>>
     */
    public function publicCards(int $limit): array
    {
        return TalentProfile::query()
            ->publicListing()
            ->with(['user', 'institution'])
            ->orderByDesc('is_open_to_opportunities')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (TalentProfile $profile): array => [
                'uuid' => $profile->uuid,
                'name' => (string) $profile->user?->display_name,
                'initials' => (string) $profile->user?->initials,
                'headline' => (string) $profile->headline,
                'bio' => $profile->bio !== null ? Str::limit($profile->bio, 280) : null,
                'categories' => array_map(
                    fn (TalentCategory $category): string => (string) $category->getLabel(),
                    $profile->categoryCases(),
                ),
                'skills' => array_values($profile->skills ?? []),
                'open_to_opportunities' => $profile->is_open_to_opportunities,
                'institution' => $profile->institution?->getTranslation('name', app()->getLocale()),
            ])
            ->values()
            ->all();
    }
}
