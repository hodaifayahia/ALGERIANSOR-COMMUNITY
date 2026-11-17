<?php

namespace App\Filament\Navigation;

use Filament\Support\Contracts\HasLabel;

/**
 * Sidebar groups of the ASR panels. Declaration order is the sidebar order (Filament sorts enum
 * groups by case position). Resources and pages set `$navigationGroup = NavigationGroup::Members`;
 * labels are translated at render time from `navigation.groups.<value>`.
 *
 * Groups carry no icon on purpose: Filament does not allow icons on both a group and its items.
 */
enum NavigationGroup: string implements HasLabel
{
    case Program = 'program';
    case Website = 'website';
    case Community = 'community';
    case Activities = 'activities';
    case Projects = 'projects';
    case Partnerships = 'partnerships';
    case Members = 'members';
    case Communication = 'communication';
    case Recognition = 'recognition';
    case Settings = 'settings';

    public function getLabel(): string
    {
        $key = "navigation.groups.{$this->value}";
        $label = __($key);

        return is_string($label) ? $label : $key;
    }
}
