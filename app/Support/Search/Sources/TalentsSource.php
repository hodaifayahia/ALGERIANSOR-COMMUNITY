<?php

namespace App\Support\Search\Sources;

use App\Enums\SearchType;
use App\Filament\Shared\Pages\Talents\TalentProfileView;
use App\Models\TalentProfile;
use App\Models\User;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Talent profiles (Phase 9 contract §6.1): the directory query of the viewer, `listed()->visibleTo()` (ADR P8-B:
 * institution visibility for members, partner visibility across institutions for partners, never a hidden or private
 * profile). Offered where the talent directory is: student, teacher and partner panels, and `/admin` for
 * administrators. Hits open TalentProfileView.
 */
final class TalentsSource extends PanelSource
{
    public const array COLUMNS = ['talent_profiles.headline', 'talent_profiles.bio'];

    public function type(): SearchType
    {
        return SearchType::Talents;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (! $viewer->can('viewAny', TalentProfile::class)) {
            return false;
        }

        return in_array($panelId, ['student', 'teacher', 'partner'], true)
            || ($panelId === 'admin' && $viewer->isAdministrator());
    }

    /**
     * @return Builder<TalentProfile>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = TalentProfile::query()
            ->select(['talent_profiles.id', 'talent_profiles.uuid', 'talent_profiles.headline', 'talent_profiles.bio', 'talent_profiles.created_at'])
            ->listed()
            ->visibleTo($viewer);

        return self::newestFirst($term->apply($query, self::COLUMNS), 'created_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof TalentProfile) {
            throw new InvalidArgumentException('TalentsSource expects a talent profile.');
        }

        $bio = trim((string) $record->bio);

        return new SearchHit(
            type: $this->type(),
            title: (string) $record->headline,
            excerpt: $bio === '' ? null : Str::limit((string) preg_replace('/\s+/u', ' ', $bio), self::EXCERPT_LENGTH, '…'),
            url: TalentProfileView::getUrl(['profile' => $record->uuid], panel: $panelId),
            date: $record->created_at,
        );
    }
}
