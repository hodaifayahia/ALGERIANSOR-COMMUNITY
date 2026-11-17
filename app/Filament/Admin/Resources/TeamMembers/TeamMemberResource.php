<?php

namespace App\Filament\Admin\Resources\TeamMembers;

use App\Filament\Admin\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Admin\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Admin\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Admin\Resources\TeamMembers\Schemas\TeamMemberForm;
use App\Filament\Admin\Resources\TeamMembers\Tables\TeamMembersTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\TeamMember;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * The team shown on the public site (contract §9.2, §8.5): ALGERIANSOR COMMUNITY members and university coordinators,
 * seeded as unpublished placeholders. A photo can be uploaded only once photo consent is recorded; "Withdraw consent"
 * clears it, deletes the photo and unpublishes the member (Law 18-07). Authorized by TeamMemberPolicy (website
 * permission group, national-only content).
 */
class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static ?string $slug = 'team-members';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::UserGroup;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 60;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.team_member.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.team_member.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof TeamMember) {
            return parent::getRecordTitle($record);
        }

        return app()->getLocale() === 'ar' ? $record->name_ar : $record->name_latin;
    }

    public static function form(Schema $schema): Schema
    {
        return TeamMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeamMembersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
