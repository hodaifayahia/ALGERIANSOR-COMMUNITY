<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Exports\AttendanceExporter;
use App\Filament\Exports\CertificateExporter;
use App\Filament\Exports\LocalizedExporter;
use App\Filament\Exports\ProjectExporter;
use App\Filament\Exports\UserExporter;
use App\Filament\Exports\VolunteerHourExporter;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Certificate;
use App\Models\EventRegistration;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerHour;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Reports page of the admin panel (Phase 9 contract §8.1, ADR P9-E, P9-E2): the five queued exports of the
 * institution view. The page needs `View:Reports`; each export is additionally offered only when the member may list
 * its records (`viewAny` of the model, the same check as the members table export). Exports run without a table, on
 * the exporter's model query, which the InstitutionScope restricts to the current view (ADR-041).
 */
class Reports extends Page
{
    public const string PERMISSION = 'View:Reports';

    /**
     * Export key => [exporter, model whose `viewAny` gates it, icon].
     *
     * @var array<string, array{0: class-string<LocalizedExporter>, 1: class-string, 2: Heroicon}>
     */
    public const array EXPORTS = [
        'members' => [UserExporter::class, User::class, Heroicon::OutlinedUsers],
        'attendance' => [AttendanceExporter::class, EventRegistration::class, Heroicon::OutlinedQrCode],
        'volunteer_hours' => [VolunteerHourExporter::class, VolunteerHour::class, Heroicon::OutlinedClock],
        'projects' => [ProjectExporter::class, Project::class, Heroicon::OutlinedLightBulb],
        'certificates' => [CertificateExporter::class, Certificate::class, Heroicon::OutlinedAcademicCap],
    ];

    protected static ?string $slug = 'reports';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Members;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 11;

    protected string $view = 'filament.reports.reports';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->checkPermissionTo(self::PERMISSION);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.reports');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.reports');
    }

    /**
     * The exports the member may start, for the cards of the view.
     *
     * @return list<string>
     */
    public function availableExports(): array
    {
        return array_values(array_filter(
            array_keys(self::EXPORTS),
            fn (string $key): bool => Gate::allows('viewAny', self::EXPORTS[$key][1]),
        ));
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return array_map(
            fn (string $key): ExportAction => $this->exportAction($key),
            array_keys(self::EXPORTS),
        );
    }

    protected function exportAction(string $key): ExportAction
    {
        [$exporter, $model, $icon] = self::EXPORTS[$key];

        return ExportAction::make($key)
            ->exporter($exporter)
            ->label(fn (): string => __("insights.reports.{$key}.title"))
            ->modalHeading(fn (): string => __("insights.reports.{$key}.title"))
            ->modalDescription(fn (): string => __("insights.reports.{$key}.description"))
            ->icon($icon)
            ->color('gray')
            ->pluralModelLabel(fn (): string => __("insights.reports.{$key}.title"))
            ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
            ->options(fn (): array => $exporter::exportOptions())
            ->columnMappingColumns(2)
            ->authorize(fn (): bool => Gate::allows('viewAny', $model));
    }
}
