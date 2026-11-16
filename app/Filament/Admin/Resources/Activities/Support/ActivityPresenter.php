<?php

namespace App\Filament\Admin\Resources\Activities\Support;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Turns raw activity log entries into readable, translated information: event labels, subject and
 * causer names, links to the subject, and an attribute-by-attribute old → new comparison.
 */
final class ActivityPresenter
{
    /**
     * Audited models known to the admin panel: translation key of the label and the resource.
     *
     * @var array<class-string<Model>, array{label: string, resource: class-string<FilamentResource>}>
     */
    public const array SUBJECT_TYPES = [
        User::class => ['label' => 'models.user.singular', 'resource' => UserResource::class],
        Faculty::class => ['label' => 'models.faculty.singular', 'resource' => FacultyResource::class],
        Department::class => ['label' => 'models.department.singular', 'resource' => DepartmentResource::class],
        Cause::class => ['label' => 'models.cause.singular', 'resource' => CauseResource::class],
        RoleModel::class => ['label' => 'models.role.singular', 'resource' => RoleResource::class],
    ];

    /**
     * Events written by the models and by the admin workflows.
     *
     * @var list<string>
     */
    public const array EVENTS = [
        'created',
        'updated',
        'deleted',
        'restored',
        'approved',
        'rejected',
        'suspended',
        'reactivated',
        'access_updated',
        'impersonation_started',
        'impersonation_ended',
        'permissions_granted',
        'permissions_revoked',
    ];

    /**
     * Log of the settings changes (SettingsServiceProvider::ACTIVITY_LOG): entries without a subject whose
     * `properties.group` names the settings group.
     */
    public const string SETTINGS_LOG = 'settings';

    /**
     * Attributes stored as raw JSON translations (`useAttributeRawValues()` on the models).
     *
     * @var list<string>
     */
    private const array TRANSLATABLE_ATTRIBUTES = ['name', 'short_name', 'description'];

    public static function eventLabel(?string $event): string
    {
        if (blank($event)) {
            return __('admin.activities.events.other');
        }

        $key = "admin.activities.events.{$event}";

        return Lang::has($key) ? __($key) : Str::headline($event);
    }

    public static function eventColor(?string $event): string
    {
        return match ($event) {
            'created', 'approved', 'reactivated', 'restored', 'permissions_granted' => 'success',
            'updated', 'access_updated' => 'info',
            'deleted', 'rejected', 'suspended', 'permissions_revoked' => 'danger',
            'impersonation_started', 'impersonation_ended' => 'warning',
            default => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function eventOptions(): array
    {
        $options = [];

        foreach (self::EVENTS as $event) {
            $options[$event] = self::eventLabel($event);
        }

        return $options;
    }

    public static function subjectTypeLabel(?string $subjectType): ?string
    {
        if (blank($subjectType)) {
            return null;
        }

        $label = self::SUBJECT_TYPES[$subjectType]['label'] ?? null;

        return $label !== null ? __($label) : class_basename($subjectType);
    }

    /**
     * @return array<string, string>
     */
    public static function subjectTypeOptions(): array
    {
        $options = [];

        foreach (self::SUBJECT_TYPES as $class => $type) {
            $options[Relation::getMorphAlias($class)] = __($type['label']);
        }

        return $options;
    }

    /**
     * The settings group of a settings entry (general, branding…), or null for other entries.
     */
    public static function settingsGroup(Activity $activity): ?string
    {
        if ($activity->log_name !== self::SETTINGS_LOG) {
            return null;
        }

        $group = $activity->getProperty('group');

        return is_string($group) && $group !== '' ? $group : null;
    }

    /**
     * Type label of the subject column: the model, or "Settings" for settings entries (they have no subject).
     */
    public static function subjectColumnLabel(Activity $activity): ?string
    {
        if (self::settingsGroup($activity) !== null) {
            return __('navigation.groups.settings');
        }

        return self::subjectTypeLabel($activity->subject_type);
    }

    /**
     * Name of the subject, or a placeholder when it has been deleted since. Settings entries are named after
     * their settings group.
     */
    public static function subjectTitle(Activity $activity): ?string
    {
        if (($group = self::settingsGroup($activity)) !== null) {
            $key = "settings.groups.{$group}";

            return Lang::has($key) ? __($key) : Str::headline($group);
        }

        if (blank($activity->subject_type)) {
            return null;
        }

        $subject = $activity->subject;

        return match (true) {
            $subject instanceof User => $subject->display_name,
            $subject instanceof Faculty, $subject instanceof Department, $subject instanceof Cause => $subject->name,
            $subject instanceof RoleModel => Role::tryFrom($subject->name)?->getLabel() ?? $subject->name,
            $subject instanceof Model => '#'.$subject->getKey(),
            default => __('admin.activities.deleted_subject'),
        };
    }

    /**
     * "Type · name" of the subject.
     */
    public static function subjectSummary(Activity $activity): ?string
    {
        $type = self::subjectColumnLabel($activity);

        if ($type === null) {
            return null;
        }

        return $type.' · '.self::subjectTitle($activity);
    }

    /**
     * Admin page of the subject (view page, else edit page) when the current member may open it.
     */
    public static function subjectUrl(Activity $activity): ?string
    {
        $subject = $activity->subject;

        if (! $subject instanceof Model) {
            return null;
        }

        $resource = self::SUBJECT_TYPES[$subject::class]['resource'] ?? null;

        if ($resource === null) {
            return null;
        }

        if ($resource::hasPage('view') && $resource::canView($subject)) {
            return $resource::getUrl('view', ['record' => $subject]);
        }

        if ($resource::hasPage('edit') && $resource::canEdit($subject)) {
            return $resource::getUrl('edit', ['record' => $subject]);
        }

        return null;
    }

    public static function causerName(Activity $activity): string
    {
        $causer = $activity->causer;

        if ($causer instanceof User) {
            return $causer->display_name;
        }

        return filled($activity->causer_id)
            ? __('admin.activities.deleted_causer')
            : __('admin.activities.system');
    }

    /**
     * The reason given for a status decision, if any.
     */
    public static function reason(Activity $activity): ?string
    {
        $reason = $activity->getProperty('reason');

        return is_string($reason) && $reason !== '' ? $reason : null;
    }

    /**
     * Labels of the changed attributes, for the table summary.
     *
     * @return list<string>
     */
    public static function changedAttributeLabels(Activity $activity): array
    {
        return array_values(array_map(
            fn (string $attribute): string => self::activityAttributeLabel($activity, $attribute),
            self::changedAttributes($activity),
        ));
    }

    /**
     * Attribute-by-attribute comparison. Each value is a list of lines (one per language for translations).
     *
     * @return list<array{attribute: string, label: string, old: list<array{text: string, locale: ?string, swatch: ?string}>, new: list<array{text: string, locale: ?string, swatch: ?string}>}>
     */
    public static function changes(Activity $activity): array
    {
        [$new, $old] = self::changeSets($activity);

        $rows = [];

        foreach (self::changedAttributes($activity) as $attribute) {
            $rows[] = [
                'attribute' => $attribute,
                'label' => self::activityAttributeLabel($activity, $attribute),
                'old' => array_key_exists($attribute, $old) ? self::formatValue($attribute, $old[$attribute]) : [],
                'new' => array_key_exists($attribute, $new) ? self::formatValue($attribute, $new[$attribute]) : [],
            ];
        }

        return $rows;
    }

    /**
     * Label of a changed attribute in the context of its entry: settings properties are labelled like the
     * fields of their settings page, model attributes like the model fields.
     */
    public static function activityAttributeLabel(Activity $activity, string $attribute): string
    {
        $group = self::settingsGroup($activity);

        if ($group !== null && ($label = self::settingsAttributeLabel($group, $attribute)) !== null) {
            return $label;
        }

        return self::attributeLabel($attribute, $activity->subject_type);
    }

    public static function attributeLabel(string $attribute, ?string $subjectType = null): string
    {
        $key = match ($attribute) {
            'name' => $subjectType === User::class ? 'models.attributes.name' : 'admin.fields.name',
            'faculty_id' => 'models.attributes.faculty',
            'department_id' => 'models.attributes.department',
            'email_verified' => 'admin.users.fields.email_verified',
            default => "models.attributes.{$attribute}",
        };

        return Lang::has($key) ? __($key) : Str::headline($attribute);
    }

    /**
     * @return list<array{text: string, locale: ?string, swatch: ?string}>
     */
    public static function formatValue(string $attribute, mixed $value): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [self::line(__('admin.activities.changes.empty_value'))];
        }

        if (in_array($attribute, self::TRANSLATABLE_ATTRIBUTES, true) && ($translations = self::translations($value)) !== null) {
            return $translations;
        }

        return match ($attribute) {
            'status' => [self::line(AccountStatus::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'locale' => [self::line(Locale::tryFrom((string) $value)?->getLabel() ?? (string) $value)],
            'is_active', 'email_verified' => [self::line((bool) $value ? __('admin.common.yes') : __('admin.common.no'))],
            'roles' => [self::line(implode(__('admin.common.list_separator'), array_map(
                fn (mixed $role): string => Role::tryFrom((string) $role)?->getLabel() ?? (string) $role,
                (array) $value,
            )))],
            'faculty_id' => [self::line(self::facultyName($value))],
            'color', 'primary_color', 'secondary_color', 'accent_color' => [self::line((string) $value, swatch: preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $value) === 1 ? (string) $value : null)],
            default => self::genericValue($value),
        };
    }

    /**
     * Any other value: yes/no for booleans, one line per language for translations (settings texts are
     * arrays keyed by locale), a comma-separated list for lists of scalars, JSON for the rest.
     *
     * @return list<array{text: string, locale: ?string, swatch: ?string}>
     */
    protected static function genericValue(mixed $value): array
    {
        if (is_bool($value)) {
            return [self::line($value ? __('admin.common.yes') : __('admin.common.no'))];
        }

        if (is_array($value) && ! array_is_list($value) && array_intersect_key($value, array_flip(Locale::values())) !== []) {
            return self::translations($value) ?? [self::line(__('admin.activities.changes.empty_value'))];
        }

        if (is_array($value) && array_is_list($value) && array_filter($value, is_scalar(...)) === $value) {
            return [self::line(implode(__('admin.common.list_separator'), array_map(strval(...), $value)))];
        }

        return [self::line(is_scalar($value) ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE))];
    }

    /**
     * Label of a settings property, as its settings page shows it (the `settings` translation group), or
     * null when the page has none.
     */
    protected static function settingsAttributeLabel(string $group, string $attribute): ?string
    {
        $keys = [
            "settings.{$group}.fields.{$attribute}.label",
            "settings.{$group}.fields.{$attribute}",
            "settings.{$group}.modules.{$attribute}.label",
        ];

        if ($attribute === 'social_links') {
            $keys[] = "settings.{$group}.sections.social.heading";
        }

        foreach ($keys as $key) {
            if (Lang::has($key) && is_string($label = __($key))) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Name of a faculty referenced by id (department entries), or the id when it no longer exists.
     */
    protected static function facultyName(mixed $id): string
    {
        $faculty = is_numeric($id) ? Faculty::query()->whereKey((int) $id)->first() : null;

        return $faculty instanceof Faculty ? $faculty->name : '#'.(is_scalar($id) ? $id : '');
    }

    /**
     * @return list<string>
     */
    protected static function changedAttributes(Activity $activity): array
    {
        [$new, $old] = self::changeSets($activity);

        /** @var list<string> $attributes */
        $attributes = array_values(array_unique([...array_keys($new), ...array_keys($old)]));

        return $attributes;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected static function changeSets(Activity $activity): array
    {
        $changes = $activity->attribute_changes;

        $new = $changes?->get('attributes');
        $old = $changes?->get('old');

        return [is_array($new) ? $new : [], is_array($old) ? $old : []];
    }

    /**
     * Raw JSON (or array) translations as one line per language, Arabic first.
     *
     * @return list<array{text: string, locale: ?string, swatch: ?string}>|null
     */
    protected static function translations(mixed $value): ?array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (! is_array($decoded)) {
                return null;
            }

            $value = $decoded;
        }

        if (! is_array($value) || array_is_list($value)) {
            return null;
        }

        $lines = [];

        foreach (Locale::cases() as $locale) {
            $translation = $value[$locale->value] ?? null;

            if (is_string($translation) && $translation !== '') {
                $lines[] = self::line($translation, $locale->value);
            }
        }

        return $lines === [] ? [self::line(__('admin.activities.changes.empty_value'))] : $lines;
    }

    /**
     * @return array{text: string, locale: ?string, swatch: ?string}
     */
    protected static function line(string $text, ?string $locale = null, ?string $swatch = null): array
    {
        return ['text' => $text, 'locale' => $locale, 'swatch' => $swatch];
    }
}
