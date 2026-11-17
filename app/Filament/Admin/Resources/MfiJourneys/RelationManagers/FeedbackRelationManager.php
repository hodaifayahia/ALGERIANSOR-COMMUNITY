<?php

namespace App\Filament\Admin\Resources\MfiJourneys\RelationManagers;

use App\Models\MfiJourney;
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
 * Feedback on a journey for the committee (Phase 7 contract §8.2): read the thread and post through JourneyService.
 */
class FeedbackRelationManager extends RelationManager
{
    protected static string $relationship = 'feedback';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('incubator.sections.feedback');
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['author', 'canvas']))
            ->columns([
                TextColumn::make('author.display_name')->label(__('models.attributes.author'))->placeholder(__('incubator.former_member')),
                TextColumn::make('body')->label(__('models.attributes.body'))->wrap(),
                TextColumn::make('canvas.version')->label(__('models.attributes.version'))->placeholder('—'),
                TextColumn::make('created_at')->label(__('models.attributes.created_at'))->dateTime(),
            ])
            ->headerActions([
                Action::make('postFeedback')
                    ->label(__('incubator.actions.post_feedback'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('mentor', $this->getOwnerRecord()))
                    ->schema([
                        Textarea::make('body')
                            ->label(__('incubator.fields.feedback'))
                            ->required()
                            ->rows(5)
                            ->maxLength((int) config('asr.incubator.feedback_max', 2000)),
                    ])
                    ->action(function (array $data): void {
                        $actor = auth()->user();
                        $journey = $this->getOwnerRecord();

                        if (! $actor instanceof User || ! $journey instanceof MfiJourney) {
                            return;
                        }

                        try {
                            app(JourneyService::class)->postFeedback($actor, $journey, (string) ($data['body'] ?? ''));
                        } catch (IncubatorException|AuthorizationException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->send();

                            return;
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title((string) collect($exception->errors())->flatten()->first())->send();

                            return;
                        }

                        Notification::make()->success()->title(__('incubator.toasts.feedback_posted'))->send();
                    }),
            ])
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleLeftRight)
            ->emptyStateHeading(__('incubator.empty_feedback'));
    }
}
