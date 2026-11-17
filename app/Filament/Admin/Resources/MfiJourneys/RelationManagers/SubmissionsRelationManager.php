<?php

namespace App\Filament\Admin\Resources\MfiJourneys\RelationManagers;

use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\User;
use App\Support\Incubator\IncubatorException;
use App\Support\Incubator\JourneyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Stage submissions of a journey for the committee (Phase 7 contract §8.2): notes, private evidence links and review;
 * approve / return go through JourneyService, which authorises `review` again.
 */
class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedInboxArrowDown;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('incubator.sections.submissions');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['reviewer', 'media']))
            ->columns([
                TextColumn::make('stage')->label(__('models.attributes.stage'))->badge(),
                TextColumn::make('status')->label(__('models.attributes.submission_status'))->badge(),
                TextColumn::make('notes')->visibleFrom('md')->label(__('models.attributes.notes'))->limit(80)->wrap(),
                TextColumn::make('created_at')->visibleFrom('md')->label(__('models.attributes.submitted_at'))->dateTime(),
                TextColumn::make('reviewer.display_name')->visibleFrom('md')->label(__('models.attributes.reviewer'))->placeholder('—'),
                TextColumn::make('review_note')->visibleFrom('md')->label(__('models.attributes.review_note'))->limit(60)->placeholder('—'),
            ])
            ->recordActions([
                Action::make('details')
                    ->label(__('incubator.actions.details'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('incubator.actions.close'))
                    ->modalContent(fn (MfiStageSubmission $record) => view('filament.incubator.partials.submissions', [
                        'submissions' => collect([$record]),
                        'reviewable' => false,
                    ])),
                Action::make('approve')
                    ->label(__('incubator.actions.approve'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (MfiStageSubmission $record): bool => (bool) auth()->user()?->can('review', $record))
                    ->schema([
                        Textarea::make('review_note')->label(__('models.attributes.review_note'))->rows(3)->maxLength(1000),
                    ])
                    ->action(fn (MfiStageSubmission $record, array $data) => $this->review($record, true, $data['review_note'] ?? null)),
                Action::make('return')
                    ->label(__('incubator.actions.return'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->visible(fn (MfiStageSubmission $record): bool => (bool) auth()->user()?->can('review', $record))
                    ->schema([
                        Textarea::make('review_note')->label(__('models.attributes.review_note'))->required()->rows(3)->maxLength(1000),
                    ])
                    ->action(fn (MfiStageSubmission $record, array $data) => $this->review($record, false, $data['review_note'] ?? null)),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInboxArrowDown)
            ->emptyStateHeading(__('incubator.empty_submissions'));
    }

    private function review(MfiStageSubmission $record, bool $approve, mixed $note): void
    {
        $actor = auth()->user();
        $journey = $this->getOwnerRecord();

        if (! $actor instanceof User || ! $journey instanceof MfiJourney || $record->mfi_journey_id !== (int) $journey->getKey()) {
            return;
        }

        try {
            app(JourneyService::class)->reviewStage($actor, $record, $approve, is_string($note) ? $note : null);
        } catch (IncubatorException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title((string) collect($exception->errors())->flatten()->first())->send();

            return;
        }

        Notification::make()->success()->title(__($approve ? 'incubator.toasts.stage_approved' : 'incubator.toasts.stage_returned'))->send();
    }
}
