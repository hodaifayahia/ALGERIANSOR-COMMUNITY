<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ViewRole as ShieldViewRole;

/**
 * Shield's read-only role page, bound to the application's RoleResource.
 */
class ViewRole extends ShieldViewRole
{
    protected static string $resource = RoleResource::class;
}
