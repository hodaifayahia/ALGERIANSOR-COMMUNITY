<?php

namespace App\Support\Search\Sources;

use App\Enums\InitiativeStatus;
use App\Enums\SearchType;
use App\Filament\Shared\Pages\Volunteering\ViewInitiative;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Models\Initiative;
use App\Models\User;
use App\Support\Campus\CampusParticipation;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Volunteering initiatives (Phase 9 contract §6.1), mirroring InitiativePolicy::view: participants see the
 * initiatives of their institution that are not drafts, plus the ones they supervise; in `/admin`, holders of
 * ViewAny:Initiative see every initiative of the institution view (InitiativeResource).
 */
final class InitiativesSource extends PanelSource
{
    public const array COLUMNS = ['initiatives.title', 'initiatives.description'];

    public function type(): SearchType
    {
        return SearchType::Initiatives;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (self::isCampusPanel($panelId)) {
            return CampusParticipation::isParticipant($viewer, 'initiatives');
        }

        return self::adminHolds($viewer, $panelId, 'ViewAny:Initiative') && $viewer->checkPermissionTo('Update:Initiative');
    }

    /**
     * @return Builder<Initiative>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = Initiative::query();

        if (! $this->inAdminPanel()) {
            $query->where('initiatives.institution_id', $viewer->institution_id)
                ->where(fn (Builder $visible): Builder => $visible
                    ->where('initiatives.status', '!=', InitiativeStatus::Draft->value)
                    ->orWhere('initiatives.supervisor_id', $viewer->getKey()));
        }

        return self::newestFirst($term->apply($query, self::COLUMNS), 'created_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof Initiative) {
            throw new InvalidArgumentException('InitiativesSource expects an initiative.');
        }

        return new SearchHit(
            type: $this->type(),
            title: $record->title,
            excerpt: self::excerpt($record->description),
            url: $panelId === 'admin'
                ? InitiativeResource::getUrl('edit', ['record' => $record], panel: 'admin')
                : ViewInitiative::getUrl(['initiative' => $record], panel: $panelId),
            date: $record->created_at,
        );
    }
}
