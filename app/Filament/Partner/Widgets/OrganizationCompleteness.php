<?php

namespace App\Filament\Partner\Widgets;

use App\Enums\Locale;
use App\Filament\Partner\Pages\OrganizationProfile;
use App\Filament\Partner\Support\PartnerContext;
use App\Models\Organization;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;

/**
 * How complete the organisation's profile is: logo, Arabic description, website and contact e-mail, each linking
 * to the organisation page.
 */
class OrganizationCompleteness extends Widget
{
    protected static ?int $sort = 2;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 1;

    /**
     * @var view-string
     */
    protected string $view = 'filament.partner.widgets.organization-completeness';

    #[Unexposed]
    public static function canView(): bool
    {
        return PartnerContext::organization() !== null;
    }

    /**
     * The checklist items (label, description, done, link) and the completion percentage.
     *
     * @return array{items: list<array{label: string, description: string, done: bool, url: string, action: string}>, completed: int, total: int, percentage: int}
     */
    public static function checklist(Organization $organization): array
    {
        $profileUrl = OrganizationProfile::getUrl(panel: 'partner');

        $checks = [
            'logo' => $organization->getFirstMedia(Organization::LOGO_COLLECTION) !== null,
            'description' => filled($organization->getTranslation('description', Locale::Ar->value, false)),
            'website' => filled($organization->website),
            'email' => filled($organization->email),
        ];

        $items = [];

        foreach ($checks as $key => $done) {
            $items[] = [
                'label' => __("partners.dashboard.completeness.items.{$key}.label"),
                'description' => __("partners.dashboard.completeness.items.{$key}.description"),
                'done' => $done,
                'url' => $profileUrl,
                'action' => __('partners.dashboard.completeness.complete'),
            ];
        }

        $completed = count(array_filter($checks));
        $total = count($checks);

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => $total,
            'percentage' => (int) round($completed / $total * 100),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $organization = PartnerContext::organization();

        return [
            'checklist' => $organization !== null ? static::checklist($organization) : null,
            'profileUrl' => OrganizationProfile::getUrl(panel: 'partner'),
        ];
    }
}
