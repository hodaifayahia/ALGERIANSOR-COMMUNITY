<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Concerns\AppliesAsrBranding;
use App\Filament\Concerns\ConfiguresAsrPanel;
use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Navigation\NavigationGroup as FilamentNavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

/**
 * `/admin` — programme management and the media cell (default panel).
 */
class AdminPanelProvider extends PanelProvider
{
    use AppliesAsrBranding;
    use ConfiguresAsrPanel;

    public function panel(Panel $panel): Panel
    {
        $panel = $this->configureAsrPanel($panel->default(), 'admin', [
            EnsureTwoFactorIsConfigured::class,
        ])
            ->pages([
                Dashboard::class,
            ])
            ->resources([
                AnnouncementResource::class,
                EventResource::class,
                InitiativeResource::class,
            ])
            ->navigationGroups($this->navigationGroups())
            // Institution switcher of national administrators (renders nothing for anyone else).
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): View => view('filament.admin.hooks.institution-switcher'),
            )
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup(NavigationGroup::Members)
                    ->navigationSort(50)
                    ->navigationIcon('heroicon-o-shield-check')
                    ->activeNavigationIcon('heroicon-s-shield-check')
                    ->navigationLabel(fn (): string => __('admin.roles.navigation_label'))
                    ->modelLabel(fn (): string => __('models.role.singular'))
                    ->pluralModelLabel(fn (): string => __('models.role.plural'))
                    ->titleCaseModelLabel(false)
                    ->localizePermissionLabels()
                    ->gridColumns(['default' => 1, 'lg' => 2])
                    ->sectionColumnSpan(1)
                    ->resourceCheckboxListColumns(['default' => 1, 'sm' => 2])
                    ->checkboxListColumns(['default' => 1, 'sm' => 2, 'lg' => 3]),
            ]);

        return $this->applyAsrBranding($panel);
    }

    /**
     * The groups of NavigationGroup, keyed by case name (how Filament matches enum groups) with labels
     * resolved at render time, so they follow the locale of each request.
     *
     * @return array<string, FilamentNavigationGroup>
     */
    protected function navigationGroups(): array
    {
        $groups = [];

        foreach (NavigationGroup::cases() as $group) {
            $groups[$group->name] = FilamentNavigationGroup::make(fn (): string => $group->getLabel());
        }

        return $groups;
    }
}
