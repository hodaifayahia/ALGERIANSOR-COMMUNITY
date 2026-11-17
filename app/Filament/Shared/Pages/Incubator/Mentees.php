<?php

namespace App\Filament\Shared\Pages\Incubator;

use App\Enums\StageSubmissionStatus;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Policies\MfiJourneyPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Incubator\JourneyService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * The MFI journeys a teacher mentors (Phase 7 contract §8.1), in the teacher panel: student, venture, stage and whether
 * a stage submission awaits review (pending ones first). The badge counts pending submissions.
 */
class Mentees extends Page implements HasTable
{
    use CampusPage;
    use InteractsWithTable;

    protected static ?string $slug = 'mentees';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 13;

    protected string $view = 'filament.incubator.mentees';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('teacher')
            && CampusParticipation::isTeacherParticipant($user, MfiJourneyPolicy::FEATURE);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.mentees');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = static::campusUser();

        if ($user === null || ! static::canAccess()) {
            return null;
        }

        $count = MfiStageSubmission::query()
            ->where('status', StageSubmissionStatus::Pending->value)
            ->whereIn('mfi_journey_id', app(JourneyService::class)->menteesOf($user)->reorder()->select('mfi_journeys.id'))
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getTitle(): string
    {
        return __('navigation.pages.mentees');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => app(JourneyService::class)->menteesOf($this->getMember())->with('student'))
            ->columns([
                TextColumn::make('student.display_name')
                    ->label(__('incubator.fields.student')),
                TextColumn::make('venture_name')
                    ->label(__('incubator.fields.venture_name'))
                    ->description(fn (MfiJourney $record): ?string => $record->tagline)
                    ->wrap(),
                TextColumn::make('stage')
                    ->label(__('incubator.fields.stage'))
                    ->badge(),
                IconColumn::make('pending_submission_exists')
                    ->label(__('incubator.fields.pending_submission'))
                    ->boolean(),
            ])
            ->recordUrl(fn (MfiJourney $record): string => MenteeJourney::getUrl(['journey' => $record->uuid]))
            ->emptyStateHeading(__('incubator.empty_mentees.heading'))
            ->emptyStateDescription(__('incubator.empty_mentees.description'))
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->paginated([10, 25, 50]);
    }
}
