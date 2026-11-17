<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\ContentToFillWidget;
use App\Filament\Admin\Widgets\InsightsOverview;
use App\Filament\Admin\Widgets\InsightsTrendsChart;
use App\Filament\Admin\Widgets\InstitutionsOverview;
use App\Filament\Admin\Widgets\MembersByFacultyChart;
use App\Filament\Admin\Widgets\MembersOverview;
use App\Filament\Admin\Widgets\PendingApprovals;
use App\Filament\Admin\Widgets\PendingPartnerApplications;
use App\Filament\Admin\Widgets\RegistrationsChart;
use App\Filament\Admin\Widgets\WelcomeCard;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\Widget;

/**
 * Admin panel home. Administrators see the membership KPIs, the activity insights (View:Insights), the pending
 * approvals and the charts;
 * other members of the panel (media and communication cell) see a welcome card. Each widget decides
 * through its own canView().
 */
class Dashboard extends BaseDashboard
{
    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.admin_dashboard');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.admin_dashboard');
    }

    /**
     * @return array<class-string<Widget>>
     */
    public function getWidgets(): array
    {
        return [
            WelcomeCard::class,
            InstitutionsOverview::class,
            MembersOverview::class,
            InsightsOverview::class,
            PendingApprovals::class,
            PendingPartnerApplications::class,
            RegistrationsChart::class,
            MembersByFacultyChart::class,
            InsightsTrendsChart::class,
            ContentToFillWidget::class,
        ];
    }

    /**
     * @return array<string, int>
     */
    public function getColumns(): array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
