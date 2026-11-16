<?php

namespace App\Filament\Admin\Resources\PartnerApplications;

use App\Filament\Admin\Resources\PartnerApplications\Pages\EditPartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ListPartnerApplications;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ViewPartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\Schemas\PartnerApplicationForm;
use App\Filament\Admin\Resources\PartnerApplications\Schemas\PartnerApplicationInfolist;
use App\Filament\Admin\Resources\PartnerApplications\Tables\PartnerApplicationsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\PartnerApplication;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * "Become a partner" applications (ADR-044), reviewed by national administrators: list by status (pending first),
 * view every field, fix typos while pending, approve, reject, resend the invitation, delete and restore.
 * Applications are platform-level (D11) and come from the public form only. Authorized by PartnerApplicationPolicy.
 */
class PartnerApplicationResource extends Resource
{
    protected static ?string $model = PartnerApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::InboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Partnerships;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'organization_name';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.partner_application.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.partner_application.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof PartnerApplication ? $record->organization_name : parent::getRecordTitle($record);
    }

    /**
     * Number of pending applications, for the members who may list them.
     */
    public static function getNavigationBadge(): ?string
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->can('viewAny', PartnerApplication::class)) {
            return null;
        }

        $count = PartnerApplication::query()->pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        return __('partners.applications.navigation_badge');
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerApplicationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PartnerApplicationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerApplications::route('/'),
            'view' => ViewPartnerApplication::route('/{record}'),
            'edit' => EditPartnerApplication::route('/{record}/edit'),
        ];
    }

    /**
     * Withdrawn or deleted applications stay reachable for restoring or erasing them (TrashedFilter, record pages).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
