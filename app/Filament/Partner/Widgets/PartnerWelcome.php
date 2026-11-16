<?php

namespace App\Filament\Partner\Widgets;

use App\Filament\Partner\Pages\OrganizationProfile;
use App\Filament\Partner\Support\PartnerContext;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;

/**
 * The partner's organisation at a glance: logo or initials, name, type, display tier (when an administrator set
 * one), whether it is listed on the public site, and the partnership start date.
 */
class PartnerWelcome extends Widget
{
    protected static ?int $sort = 1;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 1;

    /**
     * @var view-string
     */
    protected string $view = 'filament.partner.widgets.partner-welcome';

    #[Unexposed]
    public static function canView(): bool
    {
        return PartnerContext::organization() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $organization = PartnerContext::organization();

        return [
            'organization' => $organization,
            'logoUrl' => $organization?->logoUrl(),
            'initials' => $organization !== null ? static::initials((string) ($organization->short_name ?: $organization->name)) : '',
            'startedAt' => $organization?->partnership_started_at?->isoFormat('LL'),
            'profileUrl' => OrganizationProfile::getUrl(panel: 'partner'),
        ];
    }

    /**
     * Up to two initials of the organisation name (Arabic letters kept isolated with a zero-width non-joiner).
     */
    protected static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '';
        }

        $first = mb_substr($words[0], 0, 1);
        $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

        if ($last !== '' && preg_match('/\p{Arabic}/u', $first.$last) === 1) {
            return $first."\u{200C}".$last;
        }

        return mb_strtoupper($first.$last);
    }
}
