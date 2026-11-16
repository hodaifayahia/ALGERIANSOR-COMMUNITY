<?php

namespace App\Providers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Support\CauserResolver;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;
use STS\FilamentImpersonate\Facades\Impersonation;

/**
 * Admin area wiring (B4):
 *
 *  - impersonation: starting and ending it are audited, a password confirmation never survives the switch of
 *    account, and entries written while an administrator is signed in as a member name that administrator;
 *  - roles: changes made in the role editor (Filament Shield) are audited;
 *  - the wording of the impersonation banner.
 *
 * The banner itself is registered by stechstudio/filament-impersonate on the global
 * `panels::body.start` render hook, so it already appears in every panel (admin, teacher, student).
 */
class AdministrationServiceProvider extends ServiceProvider
{
    /**
     * Activity property holding the id of the administrator who was signed in as the entry's causer.
     */
    public const string IMPERSONATOR_PROPERTY = 'impersonated_by';

    /**
     * Session key of a password confirmation (written by Fortify's `password.confirm.store`, read by Laravel's
     * RequirePassword middleware for three hours).
     */
    private const string PASSWORD_CONFIRMED_AT = 'auth.password_confirmed_at';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->auditImpersonation();
        $this->attributeEntriesWrittenWhileImpersonating();
        $this->auditRoleChanges();
        $this->translateImpersonationBanner();
    }

    /**
     * Starting and ending an impersonation are written to the audit trail (causer = administrator,
     * subject = member).
     *
     * Both also forget the session's password confirmation: it belongs to whoever typed the password. Kept across
     * the switch, the administrator's confirmation would let them read or reset the member's two-factor recovery
     * codes and secret (Fortify's routes behind `password.confirm`) without the member's password, and the member's
     * would not protect the administrator's account afterwards either.
     */
    protected function auditImpersonation(): void
    {
        Event::listen(EnterImpersonation::class, function (EnterImpersonation $event): void {
            Session::forget(self::PASSWORD_CONFIRMED_AT);

            $this->logImpersonation('impersonation_started', $event->impersonator, $event->impersonated);
        });

        Event::listen(LeaveImpersonation::class, function (LeaveImpersonation $event): void {
            Session::forget(self::PASSWORD_CONFIRMED_AT);

            $this->logImpersonation('impersonation_ended', $event->impersonator, $event->impersonated);
        });
    }

    protected function logImpersonation(string $event, Authenticatable $impersonator, ?Authenticatable $impersonated): void
    {
        if (! $impersonator instanceof Model || ! $impersonated instanceof Model) {
            return;
        }

        activity()
            ->performedOn($impersonated)
            ->causedBy($impersonator)
            ->event($event)
            ->log($event);
    }

    /**
     * While an administrator is signed in as a member, entries are caused by the member's account (the signed-in
     * user), so each one also records the administrator's id in `properties.impersonated_by`: the activity log and the
     * member's data export can tell the administrator's changes from the member's own. Entries are saved one by one
     * as models (`activitylog.buffer` off, the default), so the model event sees every entry.
     */
    protected function attributeEntriesWrittenWhileImpersonating(): void
    {
        Activity::creating(function (Activity $activity): void {
            if (! Impersonation::isImpersonating()) {
                return;
            }

            $activity->properties = collect($activity->properties)
                ->put(self::IMPERSONATOR_PROPERTY, Impersonation::getImpersonatorId());
        });
    }

    /**
     * Role changes made by a signed-in member (the role editor) are written to the audit trail, subject = role:
     * `created`, `updated` (renamed) and `deleted` from the role model's events, `permissions_granted` and
     * `permissions_revoked` from spatie/laravel-permission's events (`permission.events_enabled`), with the changes in
     * the shape of model entries (`attributes` = new values, `old` = previous values). Shield saves the permissions of
     * a role with syncPermissions(), which revokes the previous set, then grants the new one: one entry each.
     *
     * Seeders (which apply config/asr-permissions.php) and console commands have no member behind them and are not
     * logged, like the faculty and cause seeders.
     */
    protected function auditRoleChanges(): void
    {
        RoleModel::created(function (RoleModel $role): void {
            $this->logRoleChange($role, 'created', ['attributes' => ['name' => $role->name]]);
        });

        RoleModel::updated(function (RoleModel $role): void {
            if ($role->wasChanged('name')) {
                $this->logRoleChange($role, 'updated', [
                    'attributes' => ['name' => $role->name],
                    'old' => ['name' => $role->getOriginal('name')],
                ]);
            }
        });

        RoleModel::deleted(function (RoleModel $role): void {
            $this->logRoleChange($role, 'deleted', ['old' => ['name' => $role->name]]);
        });

        Event::listen(PermissionAttachedEvent::class, function (PermissionAttachedEvent $event): void {
            $this->logPermissionChange($event->model, 'permissions_granted', 'attributes', $event->permissionsOrIds);
        });

        Event::listen(PermissionDetachedEvent::class, function (PermissionDetachedEvent $event): void {
            $this->logPermissionChange($event->model, 'permissions_revoked', 'old', $event->permissionsOrIds);
        });
    }

    /**
     * @param  array<string, array<string, mixed>>  $changes
     */
    protected function logRoleChange(RoleModel $role, string $event, array $changes): void
    {
        $causer = app(CauserResolver::class)->resolve();

        if ($causer === null) {
            return;
        }

        activity()
            ->performedOn($role)
            ->causedBy($causer)
            ->event($event)
            ->withChanges($changes)
            ->log($event);
    }

    /**
     * Permissions granted to (`attributes`) or revoked from (`old`) a role. Permissions given to a member directly are
     * not role changes. The names are looked up only for changes that will be logged.
     *
     * @param  'attributes'|'old'  $side
     */
    protected function logPermissionChange(Model $model, string $event, string $side, mixed $permissionsOrIds): void
    {
        if (! $model instanceof RoleModel || app(CauserResolver::class)->resolve() === null) {
            return;
        }

        $names = $this->permissionNames($permissionsOrIds);

        if ($names !== []) {
            $this->logRoleChange($model, $event, [$side => ['permissions' => $names]]);
        }
    }

    /**
     * Sorted names of the permissions a spatie/laravel-permission event carries: ids when they are granted,
     * Permission models when they are revoked.
     *
     * @return list<string>
     */
    protected function permissionNames(mixed $permissionsOrIds): array
    {
        $names = [];
        $keys = [];

        foreach (Collection::wrap($permissionsOrIds) as $permission) {
            if ($permission instanceof Permission) {
                $names[] = $permission->name;
            } elseif (is_int($permission) || is_string($permission)) {
                $keys[] = $permission;
            }
        }

        if ($keys !== []) {
            foreach (Permission::query()->whereKey($keys)->pluck('name') as $name) {
                $names[] = (string) $name;
            }
        }

        $names = array_values(array_unique($names));
        sort($names);

        return $names;
    }

    /**
     * The package's banner strings are replaced by ours (admin.impersonation.*) when the banner renders,
     * in the current locale only.
     */
    protected function translateImpersonationBanner(): void
    {
        View::composer('filament-impersonate::components.banner', function (): void {
            Lang::addLines([
                'banner.impersonating' => __('admin.impersonation.banner'),
                'banner.leave' => __('admin.impersonation.leave'),
            ], app()->getLocale(), 'filament-impersonate');
        });
    }
}
