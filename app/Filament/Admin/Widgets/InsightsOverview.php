<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Pages\Reports;
use App\Filament\Admin\Resources\Certificates\CertificateResource;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Insights\InstitutionInsights;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

/**
 * KPIs of the institution view with 6-month sparklines (Phase 9 contract §8.2, ADR P9-D). Each stat links to the
 * resource or page that holds the records when the member may open it. Access: `View:Insights`.
 */
class InsightsOverview extends StatsOverviewWidget
{
    public const string PERMISSION = 'View:Insights';

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected static ?bool $isLazyLoaded = false;

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->checkPermissionTo(self::PERMISSION);
    }

    protected function getHeading(): string
    {
        return __('insights.kpis.heading');
    }

    protected function getDescription(): string
    {
        return __('insights.kpis.description');
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $insights = app(InstitutionInsights::class);
        $kpis = $insights->kpis();
        $sparklines = $insights->sparklines();
        $reportsUrl = Reports::canAccess() ? Reports::getUrl() : null;

        $stat = fn (string $key, string $value, Heroicon $icon, ?string $url): Stat => Stat::make(__("insights.kpis.{$key}"), $value)
            ->icon($icon)
            ->chart(array_map(static fn (int|float $point): float => (float) $point, $sparklines[$key] ?? []))
            ->color('primary')
            ->url($url);

        return [
            $stat('members', $this->formatNumber($kpis['members']), Heroicon::OutlinedUsers, UserResource::canAccess() ? UserResource::getUrl('index') : null),
            $stat('posts_30d', $this->formatNumber($kpis['posts_30d']), Heroicon::OutlinedChatBubbleLeftRight, SpaceResource::canAccess() ? SpaceResource::getUrl('index') : null),
            $stat('events_held_30d', $this->formatNumber($kpis['events_held_30d']), Heroicon::OutlinedCalendarDays, $reportsUrl),
            $stat('attendance_30d', $this->formatNumber($kpis['attendance_30d']), Heroicon::OutlinedQrCode, $reportsUrl),
            $stat('volunteer_hours', $this->formatNumber($kpis['volunteer_hours']), Heroicon::OutlinedClock, $reportsUrl),
            $stat('projects_active', $this->formatNumber($kpis['projects_active']), Heroicon::OutlinedLightBulb, ProjectResource::canAccess() ? ProjectResource::getUrl('index') : null),
            $stat('certificates', $this->formatNumber($kpis['certificates']), Heroicon::OutlinedAcademicCap, CertificateResource::canAccess() ? CertificateResource::getUrl('index') : null),
        ];
    }

    /**
     * A number in the format of the interface language (French "1 234,5", Latin digits in Arabic), at most one decimal.
     */
    protected function formatNumber(int|float $value): string
    {
        $formatted = Number::format($value, maxPrecision: 1, locale: Number::defaultLocale());

        return $formatted === false ? (string) $value : $formatted;
    }
}
