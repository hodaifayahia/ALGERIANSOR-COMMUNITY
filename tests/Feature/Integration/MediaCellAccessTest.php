<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as PermissionRole;

/*
 * Cross-module: a media cell member (student + media_cell role, Access:AdminPanel) opens the admin panel
 * (Core access rules) and its welcome dashboard (B4), but no member data: the users resource, the settings
 * pages (B5) and the role editor stay closed (policies and Shield permissions).
 */

it('lets a media cell member open the admin panel but not the members resource', function (): void {
    $member = createUser(Role::MediaCell);
    $teacher = createUser(Role::Teacher);

    $dashboard = $this->actingAs($member)->get('/admin');

    $dashboard->assertOk()
        ->assertSeeText(__('admin.widgets.welcome.coming_heading'))
        ->assertDontSee(UserResource::getUrl('index', panel: 'admin'), false)
        ->assertDontSee(route('filament.admin.pages.settings.general'), false);

    $this->get(route('filament.admin.resources.users.index'))->assertForbidden();
    $this->get(route('filament.admin.resources.users.view', ['record' => $teacher]))->assertForbidden();
    $this->get(route('filament.admin.resources.users.edit', ['record' => $teacher]))->assertForbidden();
    $this->get(route('filament.admin.pages.settings.general'))->assertForbidden();
    $this->get(route('filament.admin.resources.shield.roles.index'))->assertForbidden();

    Filament::setCurrentPanel('admin');
    Livewire::test(ListUsers::class)->assertForbidden();

    // The member keeps their own student hub.
    $this->get('/student')->assertOk();
});

it('closes the admin panel to a media cell member once the role loses its admin panel access', function (): void {
    $member = createUser(Role::MediaCell);

    $this->actingAs($member)->get('/admin')->assertOk();

    PermissionRole::findByName(Role::MediaCell->value, 'web')->revokePermissionTo('Access:AdminPanel');

    $this->actingAs(User::query()->findOrFail($member->id))
        ->get('/admin')
        ->assertRedirect(url('/student'));
});
