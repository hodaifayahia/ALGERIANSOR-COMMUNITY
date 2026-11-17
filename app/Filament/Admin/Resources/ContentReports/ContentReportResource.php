<?php

namespace App\Filament\Admin\Resources\ContentReports;

use App\Enums\ReportStatus;
use App\Filament\Admin\Resources\ContentReports\Pages\ListContentReports;
use App\Filament\Admin\Resources\ContentReports\Pages\ViewContentReport;
use App\Filament\Admin\Resources\ContentReports\Schemas\ContentReportInfolist;
use App\Filament\Admin\Resources\ContentReports\Tables\ContentReportsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\ContentReport;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * The community reports queue (Phase 4 contract §8.3, §10): read-only records of the administrator's institution (all
 * of them for national administrators), resolved through ReportService and ModerationService. Authorised by
 * ContentReportPolicy (`ViewAny`/`View:ContentReport`, `Resolve:ContentReport`). The navigation badge counts open
 * reports. Owner: p4-moderation.
 */
class ContentReportResource extends Resource
{
    protected static ?string $model = ContentReport::class;

    protected static ?string $slug = 'community-reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Flag;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Community;

    protected static ?int $navigationSort = 20;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.content_report.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.content_report.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('moderation.admin.navigation');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return __('moderation.admin.record_title');
    }

    /**
     * Number of open reports, for the members who may read the queue.
     */
    public static function getNavigationBadge(): ?string
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->can('viewAny', ContentReport::class)) {
            return null;
        }

        $count = ContentReport::query()->where('status', ReportStatus::Open->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        return __('moderation.admin.navigation_badge');
    }

    public static function infolist(Schema $schema): Schema
    {
        return ContentReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContentReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContentReports::route('/'),
            'view' => ViewContentReport::route('/{record}'),
        ];
    }
}
