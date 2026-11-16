<?php

namespace App\Filament\Admin\Resources\Institutions;

use App\Filament\Admin\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Admin\Resources\Institutions\Pages\EditInstitution;
use App\Filament\Admin\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Admin\Resources\Institutions\Pages\ViewInstitution;
use App\Filament\Admin\Resources\Institutions\Schemas\InstitutionForm;
use App\Filament\Admin\Resources\Institutions\Schemas\InstitutionInfolist;
use App\Filament\Admin\Resources\Institutions\Tables\InstitutionsTable;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Institution;
use App\Models\Scopes\InstitutionScope;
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
use UnitEnum;

/**
 * Institutions (ADR-041, contract §7.1): the universities whose members use the platform, with their registration
 * rules (ADR-043). Authorized by InstitutionPolicy.
 *
 * Institution administrators reach their own record only (the Institution model's own scope and the policy) and
 * cannot change the national-only settings (InstitutionForm::NATIONAL_ONLY_FIELDS: disabled in the form and dropped
 * server-side by EditInstitution). National administrators manage every institution: the registry is platform-level
 * data, so their queries ignore the institution they are currently viewing through the switcher.
 */
class InstitutionResource extends Resource
{
    protected static ?string $model = Institution::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Members;

    /**
     * After the members (10), before the faculties (20).
     */
    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.institution.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.institution.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Institution ? $record->name : parent::getRecordTitle($record);
    }

    /**
     * Whether the signed-in member is a national administrator (D3): only they edit the national-only settings,
     * create and delete institutions.
     */
    public static function actorIsNational(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->canAccessAllInstitutions();
    }

    /**
     * National administrators see every institution whatever institution they are viewing (the registry is
     * platform-level); everyone else keeps the Institution model's own scope (their own row only, or none).
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (static::actorIsNational()) {
            $query->withoutGlobalScope(InstitutionScope::class);
        }

        return $query;
    }

    /**
     * Members and faculties of each institution. The counted rows are constrained to the institution itself, so the
     * counts ignore the viewer's institution view: a national administrator viewing B still sees A's real figures,
     * and an institution administrator only ever reaches their own institution.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withDependentCounts(Builder $query): Builder
    {
        return $query->withCount([
            'users' => fn (Builder $users): Builder => $users->withoutGlobalScope(InstitutionScope::class),
            'faculties' => fn (Builder $faculties): Builder => $faculties->withoutGlobalScope(InstitutionScope::class),
        ]);
    }

    /**
     * @return array<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name', 'short_name'];
    }

    /**
     * Code, then the name and short name in every language (JSON translations need a dedicated search).
     *
     * @param  Builder<Institution>  $query
     */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $term = trim($search);

        if ($term === '') {
            return;
        }

        $code = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('code'));

        $query->where(fn (Builder $query): Builder => $query
            ->whereRaw("lower({$code}) like ?", ['%'.mb_strtolower($term).'%'])
            ->orWhere(fn (Builder $query): Builder => TranslatableSearch::apply($query, ['name', 'short_name'], $term)));
    }

    public static function getGlobalSearchResultTitle(Model $record): string|Htmlable
    {
        return $record instanceof Institution ? $record->name : (string) static::getRecordTitle($record);
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Institution) {
            return [];
        }

        return array_filter([
            __('models.attributes.code') => $record->code,
            __('models.attributes.city') => (string) $record->city,
        ], fn (string $value): bool => $value !== '');
    }

    public static function form(Schema $schema): Schema
    {
        return InstitutionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InstitutionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InstitutionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutions::route('/'),
            'create' => CreateInstitution::route('/create'),
            'view' => ViewInstitution::route('/{record}'),
            'edit' => EditInstitution::route('/{record}/edit'),
        ];
    }

    /**
     * The record pages show the logo and the counts used by the infolist and the delete rule.
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::withDependentCounts(parent::getRecordRouteBindingEloquentQuery()->with('media'));
    }
}
