<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Per-institution overview for national administrators viewing every institution (contract §7.1): active members by
 * member type, faculties and accounts awaiting approval, one row per institution plus a totals row.
 *
 * Built from one grouped query per metric (GROUP BY institution_id) plus the list of institutions: the number of
 * queries does not grow with the number of institutions. The queries are unscoped on purpose (national figures);
 * the widget is only shown while the view is unrestricted. Institution-less accounts (national administrators,
 * partners) belong to no row.
 */
class InstitutionsOverview extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.admin.institutions.overview';

    /**
     * Member types shown as columns, in this order.
     *
     * @var list<MemberType>
     */
    public const array MEMBER_TYPES = [MemberType::Student, MemberType::Teacher, MemberType::Staff, MemberType::Alumni];

    /**
     * Column headings of the member types (plural nouns, lang/institutions.php).
     *
     * @return array<string, string>
     */
    public static function memberTypeColumns(): array
    {
        $columns = [];

        foreach (self::MEMBER_TYPES as $memberType) {
            $columns[$memberType->value] = __('institutions.overview.columns.'.match ($memberType) {
                MemberType::Student => 'students',
                MemberType::Teacher => 'teachers',
                MemberType::Staff => 'staff',
                MemberType::Alumni => 'alumni',
            });
        }

        return $columns;
    }

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && CurrentInstitution::instance()->mode() === InstitutionMode::Unrestricted
            && $user->checkPermissionTo('ViewAny:Institution');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $rows = $this->rows();

        return [
            'rows' => $rows,
            'totals' => $this->totals($rows),
            'memberTypes' => self::memberTypeColumns(),
        ];
    }

    /**
     * @return list<array{institution: Institution, url: ?string, members: array<string, int>, total: int, faculties: int, pending: int}>
     */
    public function rows(): array
    {
        $institutions = Institution::withoutGlobalScopes()->ordered()->get();

        $members = $this->activeMembersByType();
        $faculties = $this->countsByInstitution(Faculty::withoutInstitutionScope()->toBase());
        $pending = $this->countsByInstitution(
            User::withoutInstitutionScope()->where('users.status', AccountStatus::Pending->value)->toBase(),
        );

        $rows = [];

        foreach ($institutions as $institution) {
            $id = (int) $institution->getKey();
            $byType = [];

            foreach (self::MEMBER_TYPES as $memberType) {
                $byType[$memberType->value] = $members[$id][$memberType->value] ?? 0;
            }

            $rows[] = [
                'institution' => $institution,
                'url' => InstitutionResource::canView($institution) ? InstitutionResource::getUrl('view', ['record' => $institution]) : null,
                'members' => $byType,
                'total' => array_sum($byType),
                'faculties' => $faculties[$id] ?? 0,
                'pending' => $pending[$id] ?? 0,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array{institution: Institution, url: ?string, members: array<string, int>, total: int, faculties: int, pending: int}>  $rows
     * @return array{members: array<string, int>, total: int, faculties: int, pending: int}
     */
    protected function totals(array $rows): array
    {
        $members = [];

        foreach (self::MEMBER_TYPES as $memberType) {
            $members[$memberType->value] = array_sum(array_map(fn (array $row): int => $row['members'][$memberType->value], $rows));
        }

        return [
            'members' => $members,
            'total' => array_sum(array_column($rows, 'total')),
            'faculties' => array_sum(array_column($rows, 'faculties')),
            'pending' => array_sum(array_column($rows, 'pending')),
        ];
    }

    /**
     * Active, non-deleted accounts per institution and member type (one query).
     *
     * @return array<int, array<string, int>>
     */
    protected function activeMembersByType(): array
    {
        $counts = User::withoutInstitutionScope()
            ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
            ->whereNotNull('users.institution_id')
            ->where('users.status', AccountStatus::Active->value)
            ->groupBy('users.institution_id', 'user_profiles.member_type')
            ->select('users.institution_id', 'user_profiles.member_type', DB::raw('count(*) as aggregate'))
            ->toBase()
            ->get();

        $byInstitution = [];

        foreach ($counts as $count) {
            $byInstitution[(int) $count->institution_id][(string) $count->member_type] = (int) $count->aggregate;
        }

        return $byInstitution;
    }

    /**
     * Rows per institution of a base query whose table has an `institution_id` column (one query).
     *
     * @return array<int, int>
     */
    protected function countsByInstitution(QueryBuilder $query): array
    {
        $column = $query->from.'.institution_id';

        return $query
            ->whereNotNull($column)
            ->groupBy($column)
            ->select($column.' as institution_id', DB::raw('count(*) as aggregate'))
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->institution_id => (int) $row->aggregate])
            ->all();
    }
}
