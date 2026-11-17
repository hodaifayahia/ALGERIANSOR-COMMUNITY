<?php

namespace App\Filament\Shared\Resources\Announcements\Schemas;

use App\Enums\AcademicLevel;
use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Shared\Resources\Announcements\Tables\AnnouncementsTable;
use App\Models\Announcement;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Read-only view of an announcement (Phases 5-6 contract §8.2): content, audience, schedule and attachments. The read
 * report is the footer widget of ViewAnnouncement.
 */
class AnnouncementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('announcements.admin.sections.content'))
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('title')
                            ->label(__('models.attributes.title'))
                            ->columnSpanFull(),
                        TextEntry::make('priority')
                            ->label(__('models.attributes.priority'))
                            ->badge(),
                        TextEntry::make('status')
                            ->label(__('announcements.admin.columns.status'))
                            ->state(fn (Announcement $record): string => __('announcements.status.'.AnnouncementsTable::status($record)))
                            ->badge(),
                        IconEntry::make('requires_acknowledgement')
                            ->label(__('models.attributes.requires_acknowledgement'))
                            ->boolean(),
                        TextEntry::make('body')
                            ->label(__('models.attributes.body'))
                            ->state(fn (Announcement $record): HtmlString => new HtmlString($record->safeBody()))
                            ->prose()
                            ->columnSpanFull(),
                        TextEntry::make('attachments')
                            ->label(__('models.attributes.attachments'))
                            ->state(fn (Announcement $record): ?HtmlString => self::attachments($record))
                            ->placeholder(__('admin.common.not_set'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('announcements.admin.sections.audience'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('institution_name')
                            ->label(__('models.attributes.institution'))
                            ->state(fn (Announcement $record): string => InstitutionFields::name($record->institution_id) ?? __('announcements.admin.national')),
                        TextEntry::make('audience')
                            ->label(__('models.attributes.audience'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('target')
                            ->label(__('announcements.admin.fields.target'))
                            ->state(fn (Announcement $record): ?string => self::target($record))
                            ->placeholder('—'),
                        TextEntry::make('author.display_name')
                            ->label(__('announcements.admin.fields.author'))
                            ->placeholder(__('admin.common.not_set')),
                    ]),
                Section::make(__('announcements.admin.sections.schedule'))
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('publish_at')
                            ->label(__('models.attributes.publish_at'))
                            ->dateTime()
                            ->placeholder(__('announcements.admin.columns.immediately')),
                        TextEntry::make('expires_at')
                            ->label(__('models.attributes.expires_at'))
                            ->dateTime()
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('notified_at')
                            ->label(__('models.attributes.notified_at'))
                            ->dateTime()
                            ->placeholder(__('announcements.admin.fields.not_sent')),
                    ]),
            ]);
    }

    /**
     * Download links of the attachments (private route), or null.
     */
    public static function attachments(Announcement $announcement): ?HtmlString
    {
        $links = $announcement->getMedia(Announcement::ATTACHMENTS_COLLECTION)
            ->map(fn (Media $media): string => sprintf(
                '<a href="%s" class="text-primary-600 underline dark:text-primary-400" target="_blank" rel="noopener">%s</a>',
                e(route('announcements.files.show', $media->uuid)),
                e($media->file_name),
            ));

        return $links->isEmpty() ? null : new HtmlString($links->implode('<br>'));
    }

    /**
     * The chosen roles, levels, faculty, department or space.
     */
    private static function target(Announcement $announcement): ?string
    {
        return match ($announcement->audience) {
            AnnouncementAudience::All => null,
            AnnouncementAudience::Role => collect((array) $announcement->audience_roles)
                ->map(fn (string $role): string => (string) (Role::tryFrom($role)?->getLabel() ?? $role))
                ->implode(__('announcements.list_separator')),
            AnnouncementAudience::Level => collect((array) $announcement->audience_levels)
                ->map(fn (string $level): string => (string) (AcademicLevel::tryFrom($level)?->getLabel() ?? $level))
                ->implode(__('announcements.list_separator')),
            AnnouncementAudience::Faculty => $announcement->faculty()->withoutGlobalScopes()->first()?->name,
            AnnouncementAudience::Department => $announcement->department()->withoutGlobalScopes()->first()?->name,
            AnnouncementAudience::Space => $announcement->space()->withoutGlobalScopes()->first()?->name,
        };
    }
}
