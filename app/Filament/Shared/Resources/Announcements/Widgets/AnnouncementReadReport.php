<?php

namespace App\Filament\Shared\Resources\Announcements\Widgets;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use App\Support\Announcements\AnnouncementService;
use App\Support\Announcements\AnnouncementTargeting;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/**
 * Read report of an announcement (Phases 5-6 contract §8.2): the current audience with when each member read and
 * acknowledged it, filterable to those who have not acknowledged. Shown on ViewAnnouncement to those who may update
 * the announcement (AnnouncementPolicy::viewReadReport, checked again here).
 */
class AnnouncementReadReport extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    #[Locked]
    public ?Model $record = null;

    public function table(Table $table): Table
    {
        $announcement = $this->announcement();
        $summary = app(AnnouncementService::class)->readSummary($announcement);

        return $table
            ->query(fn (): Builder => $this->audienceQuery($announcement))
            ->heading(__('announcements.admin.report.heading'))
            ->description(__('announcements.admin.report.summary', $summary))
            ->defaultSort('users.id')
            ->columns([
                TextColumn::make('display_name')
                    ->label(__('models.attributes.display_name'))
                    ->state(fn (User $record): string => $record->display_name)
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('announcement_read_at')
                    ->label(__('models.attributes.read_at'))
                    ->dateTime()
                    ->placeholder(__('announcements.admin.report.not_read')),
                TextColumn::make('announcement_acknowledged_at')
                    ->label(__('models.attributes.acknowledged_at'))
                    ->dateTime()
                    ->placeholder(__('announcements.admin.report.not_acknowledged'))
                    ->visible($announcement->requires_acknowledgement),
                IconColumn::make('has_read')
                    ->label(__('announcements.admin.report.read'))
                    ->state(fn (User $record): bool => $record->getAttribute('announcement_read_at') !== null)
                    ->boolean(),
            ])
            ->filters([
                Filter::make('not_acknowledged')
                    ->label(__('announcements.admin.report.filter_not_acknowledged'))
                    ->query(fn (Builder $query): Builder => $query->whereNotIn('users.id', AnnouncementRead::query()
                        ->select('user_id')
                        ->where('announcement_id', $announcement->getKey())
                        ->whereNotNull('acknowledged_at'))),
            ])
            ->emptyStateHeading(__('announcements.admin.report.empty'));
    }

    private function announcement(): Announcement
    {
        $record = $this->record;
        $user = auth()->user();

        abort_unless($record instanceof Announcement && $user instanceof User && $user->can('viewReadReport', $record), 403);

        return $record;
    }

    /**
     * @return Builder<User>
     */
    private function audienceQuery(Announcement $announcement): Builder
    {
        $read = fn (string $column): Builder => AnnouncementRead::query()
            ->select($column)
            ->where('announcement_id', $announcement->getKey())
            ->whereColumn('announcement_reads.user_id', 'users.id')
            ->limit(1);

        return app(AnnouncementTargeting::class)->audienceQuery($announcement)
            ->addSelect([
                'announcement_read_at' => $read('read_at'),
                'announcement_acknowledged_at' => $read('acknowledged_at'),
            ])
            ->withCasts([
                'announcement_read_at' => 'datetime',
                'announcement_acknowledged_at' => 'datetime',
            ]);
    }
}
