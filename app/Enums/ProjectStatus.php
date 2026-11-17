<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of an SRFP project (Phase 7 contract §2, ADR P7-C). canTransitionTo() is the single transition table;
 * transitions happen in ProjectService / ProjectWorkflow only.
 */
enum ProjectStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case NeedsChanges = 'needs_changes';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rejected = 'rejected';

    /**
     * Whether the team may edit the content (draft, needs changes).
     */
    public function isEditableByTeam(): bool
    {
        return in_array($this, [self::Draft, self::NeedsChanges], true);
    }

    /**
     * Whether the project can be showcased (voting, public page): accepted, in progress or completed.
     */
    public function isShowcased(): bool
    {
        return in_array($this, [self::Accepted, self::InProgress, self::Completed], true);
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTargets(), true);
    }

    /**
     * @return list<self>
     */
    public function allowedTargets(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Draft, self::UnderReview],
            self::UnderReview => [self::NeedsChanges, self::Accepted, self::Rejected],
            self::NeedsChanges => [self::Submitted, self::UnderReview],
            self::Accepted => [self::InProgress],
            self::InProgress => [self::Completed],
            self::Completed, self::Rejected => [],
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::UnderReview, self::NeedsChanges => 'warning',
            self::Accepted, self::Completed => 'success',
            self::InProgress => 'primary',
            self::Rejected => 'danger',
        };
    }

    /**
     * @return list<self>
     */
    public static function showcasedCases(): array
    {
        return [self::Accepted, self::InProgress, self::Completed];
    }
}
