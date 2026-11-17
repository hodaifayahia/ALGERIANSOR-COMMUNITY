<?php

namespace App\Filament\Admin\Resources\Projects\Pages;

use App\Enums\ProjectStatus;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\User;
use App\Support\Projects\ProjectService;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectVoting;
use App\Support\Projects\ProjectWorkflow;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * One SRFP project with its reviews and the committee actions (Phase 7 contract §8.2): request changes, accept,
 * reject (note modal), start, complete, open / close voting, delete and restore. Each action is shown per
 * ProjectPolicy and goes through ProjectWorkflow / ProjectVoting / ProjectService, which authorise again.
 */
class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->decisionAction('requestChanges', ProjectStatus::NeedsChanges, Heroicon::OutlinedPencilSquare, 'warning'),
            $this->decisionAction('accept', ProjectStatus::Accepted, Heroicon::OutlinedCheckCircle, 'success'),
            $this->decisionAction('reject', ProjectStatus::Rejected, Heroicon::OutlinedXCircle, 'danger'),
            Action::make('start')
                ->label(__('projects.actions.start'))
                ->icon(Heroicon::OutlinedPlay)
                ->visible(fn (): bool => $this->actor()->can('start', $this->project()))
                ->requiresConfirmation()
                ->action(fn (): bool => $this->attempt(
                    function (User $actor): void {
                        app(ProjectWorkflow::class)->start($actor, $this->project());
                    },
                    'projects.toasts.started',
                )),
            Action::make('complete')
                ->label(__('projects.actions.complete'))
                ->icon(Heroicon::OutlinedFlag)
                ->color('success')
                ->visible(fn (): bool => $this->actor()->can('complete', $this->project()))
                ->schema([
                    Textarea::make('note')
                        ->label(__('models.attributes.decision_note'))
                        ->rows(3)
                        ->maxLength((int) config('asr.projects.text_max', 5000)),
                ])
                ->action(fn (array $data): bool => $this->attempt(
                    function (User $actor) use ($data): void {
                        app(ProjectWorkflow::class)->complete($actor, $this->project(), $data['note'] ?? null);
                    },
                    'projects.toasts.completed',
                )),
            ActionGroup::make([
                Action::make('openVoting')
                    ->label(__('projects.actions.open_voting'))
                    ->icon(Heroicon::OutlinedHandThumbUp)
                    ->visible(fn (): bool => $this->actor()->can('manageVoting', $this->project()) && ! $this->project()->votingIsOpen())
                    ->modalDescription(__('projects.actions.open_voting_description', ['days' => (int) config('asr.projects.voting_max_days', 30)]))
                    ->schema([
                        DateTimePicker::make('ends_at')
                            ->label(__('models.attributes.voting_ends_at'))
                            ->required()
                            ->native(false)
                            ->seconds(false)
                            ->minDate(now())
                            ->maxDate(now()->addDays((int) config('asr.projects.voting_max_days', 30)))
                            ->default(now()->addDays(7)->startOfHour()),
                    ])
                    ->action(fn (array $data): bool => $this->attempt(
                        function (User $actor) use ($data): void {
                            app(ProjectVoting::class)->open($actor, $this->project(), CarbonImmutable::parse((string) $data['ends_at']));
                        },
                        'projects.toasts.voting_opened',
                    )),
                Action::make('closeVoting')
                    ->label(__('projects.actions.close_voting'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('gray')
                    ->visible(fn (): bool => $this->actor()->can('manageVoting', $this->project()) && $this->project()->votingIsOpen())
                    ->requiresConfirmation()
                    ->action(fn (): bool => $this->attempt(
                        function (User $actor): void {
                            app(ProjectVoting::class)->close($actor, $this->project());
                        },
                        'projects.toasts.voting_closed',
                    )),
                Action::make('delete')
                    ->label(__('projects.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => ! $this->project()->trashed() && $this->actor()->can('delete', $this->project()))
                    ->requiresConfirmation()
                    ->action(function (): void {
                        if ($this->attempt(
                            function (User $actor): void {
                                app(ProjectService::class)->delete($actor, $this->project());
                            },
                            'projects.toasts.deleted',
                        )) {
                            $this->redirect(ProjectResource::getUrl('index'));
                        }
                    }),
                RestoreAction::make(),
            ])
                ->label(__('projects.admin.more_actions'))
                ->tooltip(__('projects.admin.more_actions')),
        ];
    }

    protected function decisionAction(string $name, ProjectStatus $decision, Heroicon $icon, string $color): Action
    {
        return Action::make($name)
            ->label(__('projects.actions.'.$name))
            ->icon($icon)
            ->color($color)
            ->visible(fn (): bool => $this->actor()->can('decide', $this->project()))
            ->modalHeading(__('projects.actions.'.$name))
            ->modalDescription(__('projects.actions.decision_description'))
            ->schema([
                Textarea::make('note')
                    ->label(__('models.attributes.decision_note'))
                    ->helperText(__('projects.fields.decision_note_help'))
                    ->required($decision !== ProjectStatus::Accepted)
                    ->rows(4)
                    ->maxLength((int) config('asr.projects.text_max', 5000)),
            ])
            ->action(fn (array $data): bool => $this->attempt(
                function (User $actor) use ($decision, $data): void {
                    app(ProjectWorkflow::class)->decide($actor, $this->project(), $decision, $data['note'] ?? null);
                },
                'projects.toasts.decided',
            ));
    }

    /**
     * Runs a service write and reports its outcome; business refusals become a danger notification.
     *
     * @param  Closure(User): mixed  $write
     */
    protected function attempt(Closure $write, string $successKey): bool
    {
        try {
            $write($this->actor());
        } catch (ProjectsException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return false;
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title((string) collect($exception->errors())->flatten()->first())->send();

            return false;
        }

        $this->refreshRecord();
        Notification::make()->success()->title(__($successKey))->send();

        return true;
    }

    protected function project(): Project
    {
        $record = $this->getRecord();

        if (! $record instanceof Project) {
            throw new LogicException('The project view page shows a project.');
        }

        return $record;
    }

    protected function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The committee actions need an authenticated administrator.');
        }

        return $user;
    }

    private function refreshRecord(): void
    {
        $this->record = $this->resolveRecord($this->project()->getRouteKey());
    }
}
