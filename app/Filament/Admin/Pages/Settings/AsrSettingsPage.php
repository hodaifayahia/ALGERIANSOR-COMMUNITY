<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Enums\Locale;
use App\Filament\Navigation\NavigationGroup;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Fieldset;
use UnitEnum;

/**
 * Base of the admin settings pages (App\Settings\* edited through filament/spatie-laravel-settings-plugin).
 *
 * Access is the Shield page permission `View:<page class basename>` (e.g. `View:ManageGeneralSettings`, see
 * config/asr-permissions.php), checked with checkPermissionTo(): a missing permission always denies, whereas
 * Shield's HasPageShield falls back to "allowed" when it cannot discover the page.
 *
 * Saves run in a database transaction (the settings and their activity log entry are written together) and
 * the page warns before leaving with unsaved changes. Titles and labels come from lang/<locale>/settings.php.
 */
abstract class AsrSettingsPage extends SettingsPage
{
    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected ?bool $hasDatabaseTransactions = true;

    protected ?bool $hasUnsavedDataChangesAlert = true;

    /**
     * Key of the page in `settings.pages.<key>` (navigation label, title, subheading).
     */
    abstract protected static function pageKey(): string;

    /**
     * Translatable properties of the settings class: arrays keyed ar, fr and en, normalised before saving.
     *
     * @return list<string>
     */
    protected static function translatableProperties(): array
    {
        return [];
    }

    /**
     * The Shield page permission that opens this page.
     */
    public static function permissionName(): string
    {
        return 'View:'.class_basename(static::class);
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->checkPermissionTo(static::permissionName());
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.pages.'.static::pageKey().'.navigation');
    }

    public function getTitle(): string
    {
        return __('settings.pages.'.static::pageKey().'.title');
    }

    public function getSubheading(): string
    {
        return __('settings.pages.'.static::pageKey().'.subheading');
    }

    public function getSavedNotificationTitle(): string
    {
        return __('settings.notifications.saved');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (static::translatableProperties() as $property) {
            $data[$property] = static::normalizeTranslations($data[$property] ?? null);
        }

        return $data;
    }

    /**
     * A translatable value as stored: every locale key in order (ar, fr, en), trimmed, blank as null.
     *
     * @return array<string, string|null>
     */
    protected static function normalizeTranslations(mixed $value): array
    {
        $translations = [];

        foreach (Locale::cases() as $locale) {
            $text = is_array($value) ? ($value[$locale->value] ?? null) : null;
            $text = is_string($text) ? trim($text) : null;

            $translations[$locale->value] = ($text === null || $text === '') ? null : $text;
        }

        return $translations;
    }

    /**
     * A blank string as null, any other string trimmed.
     */
    protected static function blankToNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * One input per locale for a translatable property: Arabic first (required, right to left), then French
     * and English (optional, left to right). Empty translations fall back to Arabic wherever they are shown.
     */
    protected function translatableFieldset(string $property, string $label, int $maxLength, bool $isMultiline = false): Fieldset
    {
        $inputs = [];

        foreach (Locale::cases() as $locale) {
            $input = $isMultiline
                ? Textarea::make("{$property}.{$locale->value}")->rows(3)
                : TextInput::make("{$property}.{$locale->value}");

            $inputs[] = $input
                ->label($locale->getLabel())
                ->validationAttribute(__('settings.common.translation_attribute', [
                    'field' => $label,
                    'locale' => $locale->getLabel(),
                ]))
                ->required($locale === Locale::Ar)
                ->maxLength($maxLength)
                ->extraInputAttributes([
                    'dir' => $locale->direction(),
                    'lang' => $locale->value,
                ]);
        }

        return Fieldset::make($label)
            ->key("{$property}-translations", isInheritable: false)
            ->columns(['default' => 1, 'lg' => 3])
            ->schema($inputs);
    }
}
