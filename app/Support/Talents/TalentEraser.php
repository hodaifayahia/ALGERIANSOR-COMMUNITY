<?php

namespace App\Support\Talents;

use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Talent data of a member for the account purge and the personal-data export (Phase 8 contract §10): force-deletes the
 * profile (trashed included) and its portfolio files; exports the profile fields and the file names.
 */
final class TalentEraser
{
    public function erase(User $user): void
    {
        foreach ($this->profiles($user) as $profile) {
            $profile->clearMediaCollection(TalentProfile::PORTFOLIO_COLLECTION);
            $profile->forceDelete();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function export(User $user): array
    {
        $profile = $this->profiles($user)->first();

        if ($profile === null) {
            return [];
        }

        return [
            'headline' => $profile->headline,
            'bio' => $profile->bio,
            'categories' => $profile->categories,
            'skills' => $profile->skills,
            'links' => $profile->links,
            'is_open_to_opportunities' => $profile->is_open_to_opportunities,
            'visibility' => $profile->visibility->value,
            'public_consent_at' => $profile->public_consent_at?->toIso8601String(),
            'hidden' => $profile->isHidden(),
            'portfolio_files' => $profile->getMedia(TalentProfile::PORTFOLIO_COLLECTION)
                ->map(fn (Media $media): string => $media->file_name)
                ->values()
                ->all(),
            'created_at' => $profile->created_at?->toIso8601String(),
            'updated_at' => $profile->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The member's profile wherever it lives (purge and export run outside any institution context).
     *
     * @return Collection<int, TalentProfile>
     */
    private function profiles(User $user): Collection
    {
        return TalentProfile::withoutInstitutionScope()->withTrashed()->where('user_id', $user->getKey())->get();
    }
}
