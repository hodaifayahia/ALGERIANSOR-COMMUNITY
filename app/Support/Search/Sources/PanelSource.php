<?php

namespace App\Support\Search\Sources;

use App\Models\User;
use App\Support\Campus\CampusParticipation;
use App\Support\Community\ContentSanitizer;
use App\Support\Search\Contracts\SearchSource;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules of the search sources (Phase 9 contract §6.1, ADR P9-B/C). A source answers for one panel: in `/admin`
 * it lists what the member's permissions cover (the admin resources), in `/student` and `/teacher` what the campus
 * module shows a participant, in `/partner` only talents and news. GlobalSearch binds the panel with forPanel();
 * without it the current Filament panel is used.
 */
abstract class PanelSource implements SearchSource
{
    public const int EXCERPT_LENGTH = 160;

    protected ?string $panelId = null;

    /**
     * A copy of the source bound to the given panel (the query differs between the admin and the campus panels).
     */
    public function forPanel(string $panelId): static
    {
        $source = clone $this;
        $source->panelId = $panelId;

        return $source;
    }

    final public function available(User $viewer, string $panelId): bool
    {
        return $viewer->isActive()
            && CampusParticipation::featureOn($this->type()->feature())
            && $this->availableIn($viewer, $panelId);
    }

    /**
     * Whether the panel offers the type to the viewer (the flag and the active account are already checked).
     */
    abstract protected function availableIn(User $viewer, string $panelId): bool;

    protected function panel(): ?string
    {
        return $this->panelId ?? Filament::getCurrentPanel()?->getId();
    }

    protected function inAdminPanel(): bool
    {
        return $this->panel() === 'admin';
    }

    protected static function isCampusPanel(string $panelId): bool
    {
        return in_array($panelId, ['student', 'teacher'], true);
    }

    /**
     * `/admin` and the permission the matching admin resource checks.
     */
    protected static function adminHolds(User $viewer, string $panelId, string $permission): bool
    {
        return $panelId === 'admin' && $viewer->checkPermissionTo($permission);
    }

    /**
     * Newest first by the type's natural date, then the id.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected static function newestFirst(Builder $query, string $dateColumn): Builder
    {
        return $query->orderByDesc($query->qualifyColumn($dateColumn))->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Plain text of at most 160 characters, or null when empty.
     */
    protected static function excerpt(?string $html): ?string
    {
        $excerpt = app(ContentSanitizer::class)->excerpt((string) $html, self::EXCERPT_LENGTH);

        return $excerpt === '' ? null : $excerpt;
    }
}
