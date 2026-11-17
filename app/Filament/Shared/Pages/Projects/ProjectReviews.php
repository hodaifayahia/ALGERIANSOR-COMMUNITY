<?php

namespace App\Filament\Shared\Pages\Projects;

use App\Enums\ProjectStatus;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\ProjectReview;
use App\Policies\ProjectPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\ReviewService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The teacher's assigned SRFP reviews (Phase 7 contract §8.1): pending first (project title, status, assigned date),
 * in the teacher panel; the navigation badge counts the reviews to do on projects under review.
 */
class ProjectReviews extends Page
{
    use CampusPage;

    protected static ?string $slug = 'project-reviews';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.projects.project-reviews';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('teacher')
            && CampusParticipation::isTeacherParticipant($user, ProjectPolicy::FEATURE);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.project_reviews');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = static::campusUser();

        if ($user === null || ! static::canAccess()) {
            return null;
        }

        $pending = app(ReviewService::class)->assignedTo($user)
            ->whereNull('submitted_at')
            ->whereHas('project', fn (Builder $query) => $query->where('status', ProjectStatus::UnderReview->value))
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public function getTitle(): string
    {
        return __('navigation.pages.project_reviews');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * @return Collection<int, ProjectReview>
     */
    public function reviews(): Collection
    {
        return app(ReviewService::class)->assignedTo($this->getMember())->with('project')->get();
    }

    public function reviewUrl(ProjectReview $review): string
    {
        return ReviewProject::getUrl(['review' => $review->uuid]);
    }
}
