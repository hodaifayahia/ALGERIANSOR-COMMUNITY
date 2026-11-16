<?php

namespace App\Filament\Admin\Resources\Support;

use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Institution-aware building blocks shared by the admin resources (contract §7.2, ADR-041).
 *
 * - Only national administrators (User::canAccessAllInstitutions()) choose an institution in a form. Everyone else
 *   works in their own institution: the field is hidden (so never dehydrated, even from forged Livewire state) and
 *   BelongsToInstitution fills `institution_id` on create and refuses any other value.
 * - The institution column and filter of the tables are shown only while every institution is listed (unrestricted
 *   mode): restricted views hold a single institution.
 * - Institution names are read without the institution scope on purpose: the list of institutions is public
 *   (registration form), and a national administrator viewing one institution must still be able to pick another.
 */
final class InstitutionFields
{
    public static function actor(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * The signed-in member is a national administrator (admin role holding Access:AllInstitutions).
     */
    public static function actorIsNational(): bool
    {
        return self::actor()?->canAccessAllInstitutions() ?? false;
    }

    /**
     * Every institution is listed (unrestricted mode: national administrator in the "all institutions" view).
     */
    public static function listsEveryInstitution(): bool
    {
        return CurrentInstitution::instance()->mode() === InstitutionMode::Unrestricted;
    }

    /**
     * The institution of the current view (member or national-view mode), else null.
     */
    public static function currentId(): ?int
    {
        return CurrentInstitution::instance()->id();
    }

    /**
     * Default of a national administrator's institution select: the institution being viewed, else the primary one.
     */
    public static function defaultId(): int
    {
        return self::currentId() ?? Institution::primaryId();
    }

    /**
     * Every institution, in display order, keyed by id. Unscoped on purpose (see the class description).
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        return Institution::withoutGlobalScopes()
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Institution $institution): array => [(int) $institution->getKey() => $institution->name])
            ->all();
    }

    /**
     * The institution a form writes to: the national administrator's choice, or the current institution for
     * everyone else (the form state of a hidden field is never trusted).
     */
    public static function resolve(mixed $chosen): ?int
    {
        if (! self::actorIsNational()) {
            return self::currentId();
        }

        return filled($chosen) && is_numeric($chosen) ? (int) $chosen : null;
    }

    /**
     * Name of an institution by id, or null. Unscoped: institution names are public.
     */
    public static function name(?int $institutionId): ?string
    {
        if ($institutionId === null) {
            return null;
        }

        return self::options()[$institutionId] ?? null;
    }

    /**
     * The institution select of a form: national administrators only, every institution offered.
     */
    public static function select(string $name = 'institution_id'): Select
    {
        return Select::make($name)
            ->label(__('models.attributes.institution'))
            ->options(fn (): array => self::options())
            ->default(fn (): int => self::defaultId())
            ->visible(fn (): bool => self::actorIsNational())
            ->native(false);
    }

    /**
     * Institution column of a table (eager-load `institution`), shown while every institution is listed.
     */
    public static function column(string $placeholder = 'admin.common.not_set'): TextColumn
    {
        return TextColumn::make('institution.name')
            ->label(__('models.attributes.institution'))
            ->placeholder(__($placeholder))
            ->visible(fn (): bool => self::listsEveryInstitution())
            ->toggleable();
    }

    /**
     * Institution filter of a table, shown while every institution is listed.
     */
    public static function filter(): SelectFilter
    {
        return SelectFilter::make('institution')
            ->label(__('models.attributes.institution'))
            ->options(fn (): array => self::options())
            ->visible(fn (): bool => self::listsEveryInstitution())
            ->query(function (Builder $query, array $data): Builder {
                $value = $data['value'] ?? null;

                if (blank($value)) {
                    return $query;
                }

                return $query->where($query->getModel()->qualifyColumn('institution_id'), (int) $value);
            });
    }

    /**
     * The `institution_id` of a record, or null.
     */
    public static function of(?Model $record): ?int
    {
        $id = $record?->getAttribute('institution_id');

        return $id !== null ? (int) $id : null;
    }
}
