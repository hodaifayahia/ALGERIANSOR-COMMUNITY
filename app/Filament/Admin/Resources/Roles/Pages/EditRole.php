<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;

/**
 * Shield's role edit page (name, guard and permissions), bound to the application's RoleResource.
 */
class EditRole extends ShieldEditRole
{
    protected static string $resource = RoleResource::class;
}
