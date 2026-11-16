<?php

namespace App\Filament\Admin\Widgets\Support;

use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Membership figures for the admin dashboard, computed with a few aggregate queries.
 *
 * "Members" are active accounts (status active, not deleted); students, teachers, staff and alumni are counted
 * by member type, which is what the programme reports on ("students" never include alumni, who have their own
 * member type, ADR-045). Monthly series cover the last N months, oldest first, the current month last. Deleted
 * accounts are never counted.
 *
 * Every query goes through Eloquent, so the institution scope applies (ADR-041): an institution administrator sees
 * the figures of their institution, a national administrator those of the institution viewed or of all of them;
 * national administrators (no institution) are counted only in the "all institutions" view. The scope qualifies its
 * column (`users.institution_id` / `user_profiles.institution_id`), so the joins below stay unambiguous.
 */
class MemberStatistics
{
    /**
     * @var array<int, list<array{month: string, member_type: ?string, status: string, aggregate: int}>>
     */
    protected array $monthlyRows = [];

    public function __construct(protected ?CarbonImmutable $now = null) {}

    /**
     * @return array{members: int, registered: int, students: int, teachers: int, staff: int, alumni: int, pending: int, new_this_month: int}
     */
    public function totals(): array
    {
        $row = User::query()
            ->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
            ->selectRaw('count(*) as registered')
            ->selectRaw('sum(case when users.status = ? then 1 else 0 end) as members', [AccountStatus::Active->value])
            ->selectRaw('sum(case when users.status = ? and user_profiles.member_type = ? then 1 else 0 end) as students', [AccountStatus::Active->value, MemberType::Student->value])
            ->selectRaw('sum(case when users.status = ? and user_profiles.member_type = ? then 1 else 0 end) as teachers', [AccountStatus::Active->value, MemberType::Teacher->value])
            ->selectRaw('sum(case when users.status = ? and user_profiles.member_type = ? then 1 else 0 end) as staff', [AccountStatus::Active->value, MemberType::Staff->value])
            ->selectRaw('sum(case when users.status = ? and user_profiles.member_type = ? then 1 else 0 end) as alumni', [AccountStatus::Active->value, MemberType::Alumni->value])
            ->selectRaw('sum(case when users.status = ? then 1 else 0 end) as pending', [AccountStatus::Pending->value])
            ->selectRaw('sum(case when users.created_at >= ? then 1 else 0 end) as new_this_month', [$this->now()->startOfMonth()->toDateTimeString()])
            ->toBase()
            ->first();

        return [
            'members' => (int) ($row->members ?? 0),
            'registered' => (int) ($row->registered ?? 0),
            'students' => (int) ($row->students ?? 0),
            'teachers' => (int) ($row->teachers ?? 0),
            'staff' => (int) ($row->staff ?? 0),
            'alumni' => (int) ($row->alumni ?? 0),
            'pending' => (int) ($row->pending ?? 0),
            'new_this_month' => (int) ($row->new_this_month ?? 0),
        ];
    }

    /**
     * Month keys (Y-m) of the last N months, oldest first.
     *
     * @return list<string>
     */
    public function months(int $months = 12): array
    {
        $start = $this->now()->startOfMonth()->subMonths($months - 1);

        $keys = [];

        for ($month = 0; $month < $months; $month++) {
            $keys[] = $start->addMonths($month)->format('Y-m');
        }

        return $keys;
    }

    /**
     * Accounts registered per month (any status), optionally only one member type.
     *
     * @return list<int>
     */
    public function registrations(int $months = 12, ?MemberType $memberType = null): array
    {
        $counts = array_fill_keys($this->months($months), 0);

        foreach ($this->monthlyRows($months) as $row) {
            if ($memberType !== null && $row['member_type'] !== $memberType->value) {
                continue;
            }

            $counts[$row['month']] += $row['aggregate'];
        }

        return array_values($counts);
    }

    /**
     * Pending accounts per month of registration.
     *
     * @return list<int>
     */
    public function pendingRegistrations(int $months = 12): array
    {
        $counts = array_fill_keys($this->months($months), 0);

        foreach ($this->monthlyRows($months) as $row) {
            if ($row['status'] === AccountStatus::Pending->value) {
                $counts[$row['month']] += $row['aggregate'];
            }
        }

        return array_values($counts);
    }

    /**
     * Active members at the end of each month, by registration date (growth curve), optionally one type.
     *
     * @return list<int>
     */
    public function activeMembersGrowth(int $months = 12, ?MemberType $memberType = null): array
    {
        $months = max(1, $months);
        $windowStart = $this->now()->startOfMonth()->subMonths($months - 1);

        $running = $this->activeMembersQuery($memberType)
            ->where('users.created_at', '<', $windowStart->toDateTimeString())
            ->count();

        $perMonth = array_fill_keys($this->months($months), 0);

        foreach ($this->monthlyRows($months) as $row) {
            if ($row['status'] !== AccountStatus::Active->value) {
                continue;
            }

            if ($memberType !== null && $row['member_type'] !== $memberType->value) {
                continue;
            }

            $perMonth[$row['month']] += $row['aggregate'];
        }

        $series = [];

        foreach ($perMonth as $count) {
            $running += $count;
            $series[] = $running;
        }

        return $series;
    }

    /**
     * Active members per faculty and member type, faculties in their display order (inactive faculties
     * only when they still have members).
     *
     * @return list<array{faculty: Faculty, student: int, teacher: int, staff: int, alumni: int, total: int}>
     */
    public function membersByFaculty(): array
    {
        $counts = UserProfile::query()
            ->join('users', 'users.id', '=', 'user_profiles.user_id')
            ->whereNull('users.deleted_at')
            ->where('users.status', AccountStatus::Active->value)
            ->whereNotNull('user_profiles.faculty_id')
            ->groupBy('user_profiles.faculty_id', 'user_profiles.member_type')
            ->select('user_profiles.faculty_id', 'user_profiles.member_type', DB::raw('count(*) as aggregate'))
            ->toBase()
            ->get();

        $byFaculty = [];

        foreach ($counts as $count) {
            $byFaculty[(int) $count->faculty_id][(string) $count->member_type] = (int) $count->aggregate;
        }

        $rows = [];

        foreach (Faculty::query()->ordered()->get() as $faculty) {
            $values = $byFaculty[$faculty->getKey()] ?? [];

            if (! $faculty->is_active && $values === []) {
                continue;
            }

            $student = $values[MemberType::Student->value] ?? 0;
            $teacher = $values[MemberType::Teacher->value] ?? 0;
            $staff = $values[MemberType::Staff->value] ?? 0;
            $alumni = $values[MemberType::Alumni->value] ?? 0;

            $rows[] = [
                'faculty' => $faculty,
                'student' => $student,
                'teacher' => $teacher,
                'staff' => $staff,
                'alumni' => $alumni,
                'total' => $student + $teacher + $staff + $alumni,
            ];
        }

        return $rows;
    }

    /**
     * Accounts registered during the window, grouped by month, member type and status.
     *
     * @return list<array{month: string, member_type: ?string, status: string, aggregate: int}>
     */
    protected function monthlyRows(int $months): array
    {
        return $this->monthlyRows[$months] ??= $this->queryMonthlyRows($months);
    }

    /**
     * @return list<array{month: string, member_type: ?string, status: string, aggregate: int}>
     */
    protected function queryMonthlyRows(int $months): array
    {
        $windowStart = $this->now()->startOfMonth()->subMonths(max(1, $months) - 1);
        $month = $this->monthExpression('users.created_at');

        $rows = User::query()
            ->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
            ->where('users.created_at', '>=', $windowStart->toDateTimeString())
            ->where('users.created_at', '<', $this->now()->startOfMonth()->addMonth()->toDateTimeString())
            ->selectRaw("{$month} as month, user_profiles.member_type as member_type, users.status as status, count(*) as aggregate")
            ->groupByRaw("{$month}, user_profiles.member_type, users.status")
            ->toBase()
            ->get();

        return $rows
            ->map(fn (object $row): array => [
                'month' => (string) $row->month,
                'member_type' => $row->member_type !== null ? (string) $row->member_type : null,
                'status' => (string) $row->status,
                'aggregate' => (int) $row->aggregate,
            ])
            ->values()
            ->all();
    }

    /**
     * @return Builder<User>
     */
    protected function activeMembersQuery(?MemberType $memberType): Builder
    {
        return User::query()
            ->where('users.status', AccountStatus::Active->value)
            ->when($memberType !== null, fn (Builder $query): Builder => $query->whereHas(
                'profile',
                fn (Builder $profile): Builder => $profile->where('member_type', $memberType?->value),
            ));
    }

    /**
     * "Y-m" of a datetime column, in the dialect of the connection.
     */
    protected function monthExpression(string $column): string
    {
        $grammar = DB::connection()->getQueryGrammar();
        $wrapped = $grammar->wrap($column);

        return match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "date_format({$wrapped}, '%Y-%m')",
            'pgsql' => "to_char({$wrapped}, 'YYYY-MM')",
            'sqlsrv' => "format({$wrapped}, 'yyyy-MM')",
            default => "strftime('%Y-%m', {$wrapped})",
        };
    }

    protected function now(): CarbonImmutable
    {
        return $this->now ?? CarbonImmutable::now();
    }
}
