<?php

namespace App\Providers\Filament;

use App\Filament\Concerns\AppliesAsrBranding;
use App\Filament\Concerns\ConfiguresAsrPanel;
use App\Filament\Partner\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * `/partner` — the space of partner organisations (ADR-044): dashboard and organisation profile. No onboarding;
 * two-factor authentication is optional. A partner whose organisation is inactive or deleted fails
 * User::canAccessPanel() and gets a 403 from EnsureUserCanAccessPanel (own-panel loop guard).
 */
class PartnerPanelProvider extends PanelProvider
{
    use AppliesAsrBranding;
    use ConfiguresAsrPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureAsrPanel($panel, 'partner')
            ->pages([
                Dashboard::class,
            ])
            ->sidebarCollapsibleOnDesktop();

        return $this->applyAsrBranding($panel);
    }
}
