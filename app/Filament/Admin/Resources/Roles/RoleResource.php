<?php

namespace App\Filament\Admin\Resources\Roles;

use App\Enums\Role;
use App\Filament\Admin\Resources\Roles\Pages\CreateRole;
use App\Filament\Admin\Resources\Roles\Pages\EditRole;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\Pages\ViewRole;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Filament Shield's role editor, published in the admin panel so role names follow the member's language: the
 * system roles (App\Enums\Role) show their translated label, custom roles keep Shield's headline of their name.
 * Everything else is Shield's: form and permission tabs, the `shield/roles` slug, the navigation and labels set on
 * the plugin (AdminPanelProvider), RolePolicy, and the permissions listed in config/filament-shield.php.
 *
 * FilamentShieldPlugin does not register its own resource when the panel already has a `RoleResource`.
 */
class RoleResource extends ShieldRoleResource
{
    public static function table(Table $table): Table
    {
        $table = parent::table($table);
        $nameColumn = $table->getColumn('name');

        if ($nameColumn instanceof TextColumn) {
            $nameColumn
                ->formatStateUsing(fn (string $state): string => static::getRoleLabel($state))
                ->searchable(query: fn (Builder $query, string $search): Builder => static::searchRoleNames($query, $search));
        }

        return $table;
    }

    /**
     * Page titles, breadcrumbs, action modals and global search results use the role label too.
     */
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        $name = $record?->getAttribute('name');

        return is_string($name) ? static::getRoleLabel($name) : parent::getRecordTitle($record);
    }

    /**
     * The topbar search matches roles like the table does: the stored name or the label in the member's language
     * (Phase 9 contract §6.1).
     *
     * @param  Builder<Model>  $query
     */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        static::searchRoleNames($query, $search);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    /**
     * The translated label of a system role, or Shield's headline of a custom role name.
     */
    protected static function getRoleLabel(string $roleName): string
    {
        return Role::tryFrom($roleName)?->getLabel() ?? Str::headline($roleName);
    }

    /**
     * Shield's search on the stored name, plus the system roles whose label in the current language contains the term.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected static function searchRoleNames(Builder $query, string $search): Builder
    {
        $term = trim($search);
        $matchingSystemRoles = array_keys(array_filter(
            Role::options(),
            fn (string $label): bool => mb_stripos($label, $term) !== false,
        ));

        return $query->where(fn (Builder $query): Builder => $query
            ->where($query->qualifyColumn('name'), 'like', "%{$term}%")
            ->orWhereIn($query->qualifyColumn('name'), $matchingSystemRoles));
    }
}
