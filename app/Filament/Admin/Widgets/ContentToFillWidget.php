<?php

namespace App\Filament\Admin\Widgets;

use App\Console\Commands\ContentCheckCommand;
use App\Filament\Admin\Pages\Settings\ManageCompanyProfileSettings;
use App\Models\User;
use App\Support\PublicSite\ContentVersion;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

/**
 * Dashboard card counting what the public site would publish unfilled (contract §9.2): `[TO FILL` placeholders and
 * missing required facts found by `asr:content-check`, with a link to the company profile page. Visible with
 * `View:ManageCompanyProfileSettings` (fail closed); excluded from Shield's widget permissions. Counts are cached
 * per content version for five minutes (lazy widget).
 */
class ContentToFillWidget extends StatsOverviewWidget
{
    public const int CACHE_SECONDS = 300;

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->checkPermissionTo(ManageCompanyProfileSettings::permissionName());
    }

    protected function getHeading(): ?string
    {
        return __('pages.widget.heading');
    }

    protected function getStats(): array
    {
        $counts = self::counts();
        $url = ManageCompanyProfileSettings::getUrl();

        return [
            Stat::make(__('pages.widget.placeholders'), $counts['placeholders'])
                ->description($counts['placeholders'] > 0 ? __('pages.widget.open') : __('pages.widget.done'))
                ->descriptionIcon($counts['placeholders'] > 0 ? Heroicon::OutlinedPencilSquare : Heroicon::OutlinedCheckCircle)
                ->color($counts['placeholders'] > 0 ? 'warning' : 'success')
                ->url($url),
            Stat::make(__('pages.widget.missing'), $counts['missing'])
                ->description($counts['missing'] > 0 ? __('pages.widget.open') : __('pages.widget.done'))
                ->descriptionIcon($counts['missing'] > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($counts['missing'] > 0 ? 'danger' : 'success')
                ->url($url),
        ];
    }

    /**
     * Published placeholders and missing required fields (asr:content-check findings that would block production).
     *
     * @return array{placeholders: int, missing: int}
     */
    public static function counts(): array
    {
        return Cache::remember('asr.content_to_fill.'.ContentVersion::current(), self::CACHE_SECONDS, function (): array {
            $placeholders = 0;
            $missing = 0;

            foreach (ContentCheckCommand::audit() as $finding) {
                if (! $finding['blocking']) {
                    continue;
                }

                $finding['status'] === ContentCheckCommand::MISSING_REQUIRED ? $missing++ : $placeholders++;
            }

            return ['placeholders' => $placeholders, 'missing' => $missing];
        });
    }
}
