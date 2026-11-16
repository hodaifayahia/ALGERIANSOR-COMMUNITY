<?php

namespace App\Providers\Filament;

use App\Filament\Concerns\AppliesAsrBranding;
use App\Filament\Concerns\ConfiguresAsrPanel;
use App\Filament\Teacher\Pages\Dashboard;
use App\Http\Middleware\EnsureOnboardingIsComplete;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * `/teacher` — the teaching and mentoring workspace. The sidebar collapses on desktop (B3 layout option)
 * to leave room for the upcoming teaching tools.
 */
class TeacherPanelProvider extends PanelProvider
{
    use AppliesAsrBranding;
    use ConfiguresAsrPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureAsrPanel($panel, 'teacher', [
            EnsureOnboardingIsComplete::class,
        ])
            ->pages([
                Dashboard::class,
            ])
            ->sidebarCollapsibleOnDesktop();

        return $this->applyAsrBranding($panel);
    }
}
