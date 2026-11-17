<?php

namespace App\Filament\Shared\Pages\Talents;

use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\TalentProfile;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One talent profile (Phase 8 contract §8.1, ADR P8-B): resolved by UUID through TalentProfile::visibleTo() (partners
 * read across institutions), 404 unless the viewer may see it; re-resolved and authorised on every request. Shows the
 * full profile, links (`noopener nofollow ugc`) and the portfolio files through the authorised download route.
 */
class TalentProfileView extends Page
{
    use CampusPage;

    protected static ?string $slug = 'talents/{profile}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.talents.talent-profile-view';

    #[Locked]
    public string $profileUuid = '';

    private ?TalentProfile $resolvedProfile = null;

    public static function canAccess(): bool
    {
        return TalentDirectory::canAccess();
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'talents.profile';
    }

    public function mount(string $profile): void
    {
        abort_unless(static::canAccess(), 403);

        $this->profileUuid = $profile;
        $this->getProfile();
    }

    public function getTitle(): string|Htmlable
    {
        return __('navigation.pages.talent_profile');
    }

    public function getProfile(): TalentProfile
    {
        if ($this->resolvedProfile === null) {
            abort_unless(Str::isUuid($this->profileUuid), 404);

            $profile = TalentProfile::query()
                ->visibleTo($this->getMember())
                ->where('uuid', $this->profileUuid)
                ->with(['user.profile.faculty', 'institution', 'media'])
                ->first();

            abort_unless($profile !== null && $this->getMember()->can('view', $profile), 404);
            $this->resolvedProfile = $profile;
        }

        return $this->resolvedProfile;
    }

    /**
     * Portfolio files behind the authorised download route (never a disk URL).
     *
     * @return list<array{name: string, url: string, size: string}>
     */
    public function portfolioFiles(): array
    {
        $profile = $this->getProfile();

        if (! $this->getMember()->can('downloadPortfolio', $profile)) {
            return [];
        }

        return $profile->getMedia(TalentProfile::PORTFOLIO_COLLECTION)
            ->map(fn (Media $media): array => [
                'name' => $media->file_name,
                'url' => route('talents.files.show', ['media' => $media->uuid]),
                'size' => $media->human_readable_size,
            ])
            ->values()
            ->all();
    }
}
