<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole as ShieldCreateRole;

/**
 * Shield's role creation page (name, guard and permissions), bound to the application's RoleResource.
 */
class CreateRole extends ShieldCreateRole
{
    protected static string $resource = RoleResource::class;
}
