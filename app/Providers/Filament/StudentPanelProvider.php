<?php

namespace App\Providers\Filament;

use App\Filament\Concerns\AppliesAsrBranding;
use App\Filament\Concerns\ConfiguresAsrPanel;
use App\Filament\Student\Pages\Dashboard;
use App\Http\Middleware\EnsureOnboardingIsComplete;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * `/student` — the personal hub of students and staff members. Top navigation (B3 layout option) so
 * the hub reads like a social app rather than an admin tool.
 */
class StudentPanelProvider extends PanelProvider
{
    use AppliesAsrBranding;
    use ConfiguresAsrPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureAsrPanel($panel, 'student', [
            EnsureOnboardingIsComplete::class,
        ])
            ->pages([
                Dashboard::class,
            ])
            ->topNavigation();

        return $this->applyAsrBranding($panel);
    }
}
