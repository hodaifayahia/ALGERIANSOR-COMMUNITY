<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\MemberType;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Widgets\Concerns\ShowsMemberStatistics;
use App\Filament\Admin\Widgets\Support\MemberStatistics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/**
 * Membership KPIs with 12-month sparklines, for the institution(s) of the view (MemberStatistics is scoped).
 * Alumni have their own card; "students" are current students only. Verified hours and initiatives join in Phase 6,
 * when the data exists; nothing is estimated here.
 */
class MembersOverview extends StatsOverviewWidget
{
    use ShowsMemberStatistics;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getHeading(): string
    {
        return __('admin.widgets.members_overview.heading');
    }

    protected function getDescription(): string
    {
        return __('admin.widgets.members_overview.description');
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $statistics = new MemberStatistics;
        $totals = $statistics->totals();

        return [
            Stat::make(__('admin.widgets.members_overview.members'), static::formatCount($totals['members']))
                ->description(__('admin.widgets.members_overview.members_description', ['count' => static::formatCount($totals['registered'])]))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->chart(static::sparkline($statistics->activeMembersGrowth()))
                ->color('primary'),
            Stat::make(__('admin.widgets.members_overview.students'), static::formatCount($totals['students']))
                ->description(__('admin.widgets.members_overview.active_members_description'))
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->chart(static::sparkline($statistics->activeMembersGrowth(memberType: MemberType::Student)))
                ->color('info'),
            Stat::make(__('admin.widgets.members_overview.teachers'), static::formatCount($totals['teachers']))
                ->description(__('admin.widgets.members_overview.active_members_description'))
                ->descriptionIcon(Heroicon::OutlinedPresentationChartBar)
                ->chart(static::sparkline($statistics->activeMembersGrowth(memberType: MemberType::Teacher)))
                ->color('success'),
            Stat::make(__('admin.widgets.members_overview.staff'), static::formatCount($totals['staff']))
                ->description(__('admin.widgets.members_overview.active_members_description'))
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->chart(static::sparkline($statistics->activeMembersGrowth(memberType: MemberType::Staff)))
                ->color('gray'),
            Stat::make(__('admin.widgets.members_overview.alumni'), static::formatCount($totals['alumni']))
                ->description(__('admin.widgets.members_overview.alumni_description'))
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->chart(static::sparkline($statistics->activeMembersGrowth(memberType: MemberType::Alumni)))
                ->color('warning'),
            Stat::make(__('admin.widgets.members_overview.pending'), static::formatCount($totals['pending']))
                ->description($totals['pending'] > 0
                    ? __('admin.widgets.members_overview.pending_description')
                    : __('admin.widgets.members_overview.pending_none'))
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->chart(static::sparkline($statistics->pendingRegistrations()))
                ->color($totals['pending'] > 0 ? 'warning' : 'gray')
                ->url(UserResource::getUrl('index', ['activeTab' => 'pending'])),
            Stat::make(__('admin.widgets.members_overview.new_this_month'), static::formatCount($totals['new_this_month']))
                ->description(__('admin.widgets.members_overview.new_this_month_description'))
                ->descriptionIcon(Heroicon::OutlinedUserPlus)
                ->chart(static::sparkline($statistics->registrations()))
                ->color('primary'),
        ];
    }

    /**
     * A count in the number format of the interface language, like Filament's numeric columns: French
     * "1 234", not the English "1,234" (a decimal to French readers), and Latin digits in Arabic
     * (Locale::numberLocale(), kept current by AppServiceProvider).
     */
    protected static function formatCount(int $count): string
    {
        $formatted = Number::format($count, locale: Number::defaultLocale());

        return $formatted === false ? (string) $count : $formatted;
    }

    /**
     * @param  list<int>  $values
     * @return array<float>
     */
    protected static function sparkline(array $values): array
    {
        return array_map(static fn (int $value): float => (float) $value, $values);
    }
}
