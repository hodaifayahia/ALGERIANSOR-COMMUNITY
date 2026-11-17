<?php

namespace App\Filament\Admin\Resources\SiteImages\Pages;

use App\Enums\Locale;
use App\Filament\Admin\Resources\SiteImages\Actions\ResetSiteImageAction;
use App\Filament\Admin\Resources\SiteImages\SiteImageResource;
use App\Models\SiteImage;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

/**
 * Upload or replace a site image and edit its alternative text. The translations of `alt` are filled and saved as
 * a whole (`alt.ar`, `alt.fr`, `alt.en`); empty ones are dropped so the public site falls back to Arabic.
 */
class EditSiteImage extends EditRecord
{
    protected static string $resource = SiteImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ResetSiteImageAction::make()
                ->after(function (): void {
                    $this->getRecord()->refresh();
                    $this->fillForm();
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $translations = $record instanceof SiteImage ? $record->getTranslations('alt') : [];

        $data['alt'] = [];

        foreach (Locale::cases() as $locale) {
            $data['alt'][$locale->value] = $translations[$locale->value] ?? null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['alt'] = self::filledTranslations($data['alt'] ?? null);
        $data['updated_by'] = Filament::auth()->id();

        return $data;
    }

    /**
     * Every locale, trimmed; an empty translation becomes null, which removes it (spatie/laravel-translatable drops
     * null translations when reading).
     *
     * @return array<string, string|null>
     */
    public static function filledTranslations(mixed $translations): array
    {
        $filled = [];

        foreach (Locale::cases() as $locale) {
            $text = is_array($translations) ? ($translations[$locale->value] ?? null) : null;

            $filled[$locale->value] = is_string($text) && trim($text) !== '' ? trim($text) : null;
        }

        return $filled;
    }
}
