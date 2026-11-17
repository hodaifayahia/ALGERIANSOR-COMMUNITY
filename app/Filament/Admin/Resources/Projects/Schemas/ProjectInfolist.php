<?php

namespace App\Filament\Admin\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use App\Models\Activity;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Support\Projects\ProjectWorkflow;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One SRFP project for the committee (Phase 7 contract §8.2): every field, causes, team, attachment links (private
 * route), decision note, voting window and votes, and the status history (activity `status_changed`).
 */
class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('projects.sections.details'))
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextEntry::make('title')->label(__('models.attributes.title'))->columnSpanFull(),
                    TextEntry::make('status')->label(__('models.attributes.project_status'))->badge(),
                    TextEntry::make('category')->label(__('models.attributes.project_category'))->badge(),
                    TextEntry::make('summary')->label(__('models.attributes.summary'))->columnSpanFull(),
                    TextEntry::make('problem')->label(__('models.attributes.problem'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('target_community')->label(__('models.attributes.target_community'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('solution')->label(__('models.attributes.solution'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('budget_estimate')->label(__('models.attributes.budget_estimate'))->numeric(2)->placeholder('—'),
                    TextEntry::make('duration_months')->label(__('models.attributes.duration_months'))->placeholder('—'),
                    TextEntry::make('required_support')->label(__('models.attributes.required_support'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('causes.name')->label(__('models.attributes.causes'))->badge()->placeholder('—')->columnSpanFull(),
                ]),
            Section::make(__('models.attributes.team'))
                ->icon(Heroicon::OutlinedUsers)
                ->schema([
                    TextEntry::make('team')
                        ->hiddenLabel()
                        ->state(fn (Project $record): array => $record->members()->with('user')->get()
                            ->map(fn (ProjectMember $member): string => ($member->user->display_name ?? __('projects.workspace.former_member')).' — '.$member->role->getLabel())
                            ->all())
                        ->listWithLineBreaks()
                        ->bulleted()
                        ->placeholder('—'),
                    TextEntry::make('is_public')
                        ->label(__('projects.workspace.public_page'))
                        ->formatStateUsing(fn (bool $state): string => $state ? __('projects.workspace.public_yes') : __('projects.workspace.public_no')),
                ]),
            Section::make(__('models.attributes.attachments'))
                ->icon(Heroicon::OutlinedPaperClip)
                ->schema([
                    TextEntry::make('attachments')
                        ->hiddenLabel()
                        ->state(fn (Project $record): array => $record->getMedia(Project::ATTACHMENTS_COLLECTION)
                            ->map(fn (Media $media): HtmlString => new HtmlString(sprintf(
                                '<a href="%s" class="text-primary-600 hover:underline dark:text-primary-400">%s</a>',
                                e(route('projects.files.show', $media->uuid)),
                                e($media->file_name),
                            )))
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder(__('projects.workspace.no_attachments')),
                ]),
            Section::make(__('projects.admin.sections.decision'))
                ->icon(Heroicon::OutlinedScale)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextEntry::make('submitted_at')->label(__('models.attributes.submitted_at'))->dateTime()->placeholder('—'),
                    TextEntry::make('decided_at')->label(__('models.attributes.decided_at'))->dateTime()->placeholder('—'),
                    TextEntry::make('decider.display_name')->label(__('models.attributes.decided_by'))->placeholder('—'),
                    TextEntry::make('completed_at')->label(__('models.attributes.completed_at'))->dateTime()->placeholder('—'),
                    TextEntry::make('decision_note')->label(__('models.attributes.decision_note'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('voting_starts_at')->label(__('models.attributes.voting_starts_at'))->dateTime()->placeholder('—'),
                    TextEntry::make('voting_ends_at')->label(__('models.attributes.voting_ends_at'))->dateTime()->placeholder('—'),
                    TextEntry::make('votes')
                        ->label(__('models.attributes.votes'))
                        ->state(fn (Project $record): int => $record->votes()->count()),
                ]),
            Section::make(__('projects.admin.sections.history'))
                ->icon(Heroicon::OutlinedClock)
                ->collapsible()
                ->schema([
                    TextEntry::make('history')
                        ->hiddenLabel()
                        ->state(fn (Project $record): array => Activity::query()
                            ->whereMorphedTo('subject', $record)
                            ->with('causer')
                            ->where('event', ProjectWorkflow::EVENT_STATUS_CHANGED)
                            ->latest('id')
                            ->limit(30)
                            ->get()
                            ->map(fn (Activity $activity): string => self::historyLine($activity))
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('—'),
                ]),
        ]);
    }

    private static function historyLine(Activity $activity): string
    {
        $from = ProjectStatus::tryFrom((string) $activity->getProperty('from'));
        $to = ProjectStatus::tryFrom((string) $activity->getProperty('to'));
        $causer = $activity->causer;

        return __('projects.admin.history_line', [
            'date' => $activity->created_at?->isoFormat('LLL'),
            'from' => $from?->getLabel() ?? '—',
            'to' => $to?->getLabel() ?? '—',
            'by' => $causer !== null ? (string) $causer->getAttribute('display_name') : '—',
        ]).(filled($activity->getProperty('note')) ? ' — '.(string) $activity->getProperty('note') : '');
    }
}
