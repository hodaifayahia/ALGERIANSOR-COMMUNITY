<?php

namespace App\Filament\Admin\Resources\Projects\RelationManagers;

use App\Enums\Role;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * The rubric reviews of a project (Phase 7 contract §8.2): reviewer, recommendation, total, submission and private
 * comment; the committee assigns active teacher participants of the project's institution and unassigns pending
 * reviews, through ProjectWorkflow (custom actions, not AttachAction).
 */
class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('models.project_review.plural');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.project_review.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.project_review.plural');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['reviewer', 'project']))
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('reviewer.display_name')
                    ->label(__('models.attributes.reviewer'))
                    ->placeholder(__('projects.workspace.former_member'))
                    ->weight(FontWeight::Medium),
                TextColumn::make('recommendation')
                    ->label(__('models.attributes.recommendation'))
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('total')
                    ->label(__('models.attributes.total'))
                    ->numeric(2)
                    ->placeholder('—'),
                TextColumn::make('submitted_at')
                    ->label(__('models.attributes.submitted_at'))
                    ->dateTime()
                    ->placeholder(__('projects.reviews.pending')),
                TextColumn::make('public_comment')
                    ->label(__('models.attributes.public_comment'))
                    ->limit(80)
                    ->tooltip(fn (ProjectReview $record): ?string => $record->public_comment)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('private_comment')
                    ->label(__('models.attributes.private_comment'))
                    ->limit(80)
                    ->tooltip(fn (ProjectReview $record): ?string => $record->private_comment)
                    ->visible(fn (): bool => $this->actor()->checkPermissionTo('View:Project'))
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                $this->assignAction(),
            ])
            ->recordActions([
                $this->unassignAction(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading(__('projects.admin.reviews_empty'));
    }

    protected function assignAction(): Action
    {
        return Action::make('assignReviewers')
            ->label(__('projects.actions.assign_reviewers'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn (): bool => $this->actor()->can('assignReviewers', $this->project()))
            ->modalHeading(__('projects.actions.assign_reviewers'))
            ->schema([
                Select::make('reviewers')
                    ->label(__('projects.fields.reviewers'))
                    ->helperText(__('projects.fields.reviewers_help'))
                    ->multiple()
                    ->required()
                    ->native(false)
                    ->searchable()
                    ->options(fn (): array => $this->eligibleTeachers()
                        ->orderBy('name')
                        ->limit(200)
                        ->get()
                        ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => $user->display_name])
                        ->all()),
            ])
            ->action(function (array $data): void {
                $ids = array_map('intval', (array) ($data['reviewers'] ?? []));
                $reviewers = $this->eligibleTeachers()->whereIn('id', $ids)->get();

                $this->attempt(function (User $actor) use ($reviewers): void {
                    app(ProjectWorkflow::class)->assignReviewers($actor, $this->project(), $reviewers);
                }, 'projects.toasts.reviewers_assigned');
            });
    }

    protected function unassignAction(): Action
    {
        return Action::make('unassign')
            ->label(__('projects.actions.unassign'))
            ->icon(Heroicon::OutlinedUserMinus)
            ->color('danger')
            ->visible(fn (ProjectReview $record): bool => $this->actor()->can('delete', $record))
            ->requiresConfirmation()
            ->action(function (ProjectReview $record): void {
                $this->attempt(function (User $actor) use ($record): void {
                    app(ProjectWorkflow::class)->unassignReviewer($actor, $record);
                }, 'projects.toasts.reviewer_unassigned');
            });
    }

    /**
     * Active teacher participants of the project's institution not yet assigned.
     *
     * @return Builder<User>
     */
    protected function eligibleTeachers(): Builder
    {
        $project = $this->project();

        if (! CampusParticipation::featureOn(ProjectPolicy::FEATURE)) {
            return User::withoutInstitutionScope()->whereRaw('1 = 0');
        }

        return User::withoutInstitutionScope()
            ->where('institution_id', $project->institution_id)
            ->active()
            ->role(Role::Teacher->value)
            ->whereNotIn('id', ProjectReview::query()
                ->where('project_id', $project->getKey())
                ->whereNotNull('reviewer_id')
                ->select('reviewer_id'));
    }

    /**
     * @param  \Closure(User): void  $write
     */
    protected function attempt(\Closure $write, string $successKey): void
    {
        try {
            $write($this->actor());
        } catch (ProjectsException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__($successKey))->send();
    }

    protected function project(): Project
    {
        $project = $this->getOwnerRecord();

        if (! $project instanceof Project) {
            throw new LogicException('The reviews relation manager belongs to a project.');
        }

        return $project;
    }

    protected function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Review actions need an authenticated administrator.');
        }

        return $user;
    }
}
