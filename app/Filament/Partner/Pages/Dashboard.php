<?php

namespace App\Filament\Partner\Pages;

use App\Filament\Partner\Support\PartnerContext;
use App\Filament\Partner\Widgets\OrganizationCompleteness;
use App\Filament\Partner\Widgets\PartnerWelcome;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Partner panel home ("Welcome, {organisation}"): the organisation at a glance (PartnerWelcome), how complete its
 * profile is (OrganizationCompleteness) and what the partner space will offer in a later version. The "coming next"
 * cards name platform features only, with no dates or numbers (contract §7.7).
 */
class Dashboard extends BaseDashboard
{
    /**
     * Platform features planned for partners (roadmap phases 7, 10 and 12), in the order they are listed.
     *
     * @var list<array{key: string, icon: Heroicon, color: string}>
     */
    public const array COMING_NEXT = [
        ['key' => 'opportunities', 'icon' => Heroicon::OutlinedBriefcase, 'color' => 'primary'],
        ['key' => 'volunteering', 'icon' => Heroicon::OutlinedHandRaised, 'color' => 'secondary'],
        ['key' => 'events', 'icon' => Heroicon::OutlinedCalendarDays, 'color' => 'accent'],
        ['key' => 'impact', 'icon' => Heroicon::OutlinedChartBar, 'color' => 'primary'],
    ];

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.partner_dashboard');
    }

    public function getTitle(): string|Htmlable
    {
        $organization = PartnerContext::organization();

        return $organization !== null
            ? __('partners.dashboard.title', ['organization' => $organization->name])
            : __('navigation.pages.partner_dashboard');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('partners.dashboard.subheading');
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            PartnerWelcome::class,
            OrganizationCompleteness::class,
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getWidgetsContentComponent(),
                View::make('filament.partner.dashboard.coming-next')
                    ->viewData(['items' => self::COMING_NEXT]),
            ]);
    }
}
