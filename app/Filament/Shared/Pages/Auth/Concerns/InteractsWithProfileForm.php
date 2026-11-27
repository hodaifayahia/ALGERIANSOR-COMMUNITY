<?php

namespace App\Filament\Shared\Pages\Auth\Concerns;

use App\Models\Cause;
use App\Models\User;
use App\Support\Brand\IllustratedAvatars;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Form components shared by the onboarding wizard and the profile page: the profile photo upload, the illustrated
 * avatar picker and the cause picker (local causes of the member's institution and the UN SDGs, rendered as cards in
 * their own colours).
 *
 * Causes are loaded and synced by hand (not through `relationship()`) so the card view gets the full
 * cause data and causes deactivated by an administrator are kept instead of being silently detached.
 */
trait InteractsWithProfileForm
{
    /**
     * Active causes of the current request (local causes first, then the SDGs in goal order).
     *
     * @var Collection<int, Cause>|null
     */
    protected ?Collection $selectableCauses = null;

    /**
     * Single photo in the `avatar` media collection. The original stays on the private disk; the preview
     * shows the re-encoded `preview` conversion (EXIF stripped), never the original file.
     */
    protected function getAvatarFormComponent(): SpatieMediaLibraryFileUpload
    {
        $maxKilobytes = (int) config('asr.uploads.avatar_max_kb');

        return SpatieMediaLibraryFileUpload::make('avatar')
            ->label(__('profile.fields.avatar.label'))
            ->helperText(__('profile.fields.avatar.helper', [
                'size' => (string) round($maxKilobytes / 1024, 1),
            ]))
            ->collection(User::AVATAR_COLLECTION)
            ->conversion('preview')
            ->avatar()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize($maxKilobytes)
            ->imageEditor()
            ->circleCropper();
    }

    /**
     * The nine illustrated avatars as radio options (native radios: keyboard and screen-reader friendly). The picked one
     * is the member's picture wherever they have no photo; an uploaded photo always takes precedence.
     */
    protected function getAvatarPresetFormComponent(): Radio
    {
        return Radio::make('avatar_preset')
            ->label(__('profile.fields.avatar_preset.label'))
            ->helperText(__('profile.fields.avatar_preset.helper'))
            ->options(fn (): array => collect(IllustratedAvatars::presets())
                ->mapWithKeys(fn (int $preset): array => [$preset => new HtmlString(sprintf(
                    '<img src="%s" alt="%s" width="56" height="56" loading="lazy" class="size-14 rounded-full bg-gray-50 ring-1 ring-gray-200 dark:bg-white/5 dark:ring-white/10">',
                    e(IllustratedAvatars::url($preset)),
                    e(__('profile.fields.avatar_preset.option', ['number' => $preset])),
                ))])
                ->all())
            ->inline();
    }

    /**
     * Multi-choice cause picker (at most `asr.registration.max_causes`). Option keys are cause ids as strings.
     */
    protected function getCausesFormComponent(): CheckboxList
    {
        return CheckboxList::make('causes')
            ->label(__('profile.fields.causes.label'))
            ->options(fn (): array => $this->getSelectableCauses()
                ->mapWithKeys(fn (Cause $cause): array => [(string) $cause->getKey() => $cause->name])
                ->all())
            ->maxItems((int) config('asr.registration.max_causes'))
            ->validationMessages([
                'max' => __('profile.validation.causes_max', ['max' => (int) config('asr.registration.max_causes')]),
            ])
            ->view('filament.shared.forms.cause-picker')
            ->viewData(fn (): array => [
                'causeGroups' => $this->getCauseCardGroups(),
            ]);
    }

    /**
     * The member whose profile the page edits.
     */
    abstract protected function getMember(): User;

    /**
     * Active shared causes (SDGs and causes shared by every institution) and the active local causes of the member's
     * own institution (ADR-041). The scope would already do it for a member; the explicit filter keeps the choice
     * the member's own whatever the institution view (a member without institution only sees shared causes).
     *
     * @return Collection<int, Cause>
     */
    protected function getSelectableCauses(): Collection
    {
        $institutionId = $this->getMember()->institution_id;

        return $this->selectableCauses ??= Cause::withoutInstitutionScope()
            ->where(function (Builder $query) use ($institutionId): void {
                $query->whereNull('institution_id');

                if ($institutionId !== null) {
                    $query->orWhere('institution_id', $institutionId);
                }
            })
            ->active()
            ->ordered()
            ->get();
    }

    /**
     * The member's current causes as form state (string ids, like the checkbox values).
     *
     * @return list<string>
     */
    protected function getCauseState(User $user): array
    {
        return $user->causes()
            ->pluck('causes.id')
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all();
    }

    /**
     * Sync the selectable causes with the submitted ids. Causes that are no longer selectable (deactivated)
     * stay attached: the member did not remove them.
     *
     * @param  array<int|string>  $submittedIds
     */
    protected function syncCauses(User $user, array $submittedIds): void
    {
        $selectableIds = $this->getSelectableCauses()->modelKeys();

        $selectedIds = array_values(array_intersect(
            $selectableIds,
            array_map(intval(...), $submittedIds),
        ));

        $keptIds = $user->causes()
            ->whereKeyNot($selectableIds)
            ->pluck('causes.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $user->causes()->sync([...$selectedIds, ...$keptIds]);
    }

    /**
     * Cards of the cause picker, grouped as local causes then SDGs.
     *
     * @return list<array{key: string, heading: string, description: string, causes: list<array{value: string, label: string, description: ?string, badge: ?string, color: string, foreground: string, icon: Heroicon}>}>
     */
    protected function getCauseCardGroups(): array
    {
        $groups = [];

        foreach (['local' => false, 'sdg' => true] as $key => $isSdg) {
            $cards = $this->getSelectableCauses()
                ->filter(fn (Cause $cause): bool => $cause->isSdg() === $isSdg)
                ->map(fn (Cause $cause): array => $this->toCauseCard($cause))
                ->values()
                ->all();

            if ($cards === []) {
                continue;
            }

            $groups[] = [
                'key' => $key,
                'heading' => __("profile.causes.groups.{$key}.heading"),
                'description' => __("profile.causes.groups.{$key}.description"),
                'causes' => $cards,
            ];
        }

        return $groups;
    }

    /**
     * @return array{value: string, label: string, description: ?string, badge: ?string, color: string, foreground: string, icon: Heroicon}
     */
    protected function toCauseCard(Cause $cause): array
    {
        $name = (string) $cause->name;
        $shortName = trim((string) $cause->short_name);
        $label = $shortName !== '' ? $shortName : $name;
        $description = trim((string) $cause->description);

        if ($description === '' && $label !== $name) {
            $description = $name;
        }

        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $cause->color) === 1
            ? strtoupper((string) $cause->color)
            : '#0E7C86';

        return [
            'value' => (string) $cause->getKey(),
            'label' => $label,
            'description' => $description !== '' ? Str::limit($description, 160) : null,
            'badge' => $cause->isSdg() ? __('profile.causes.sdg_badge', ['number' => $cause->sdg_number]) : null,
            'color' => $color,
            'foreground' => static::readableForegroundFor($color),
            'icon' => $cause->heroicon() ?? Heroicon::OutlinedSparkles,
        ];
    }

    /**
     * Ink or white, whichever has the higher WCAG contrast ratio on the given `#RRGGBB` colour.
     */
    protected static function readableForegroundFor(string $hexColor): string
    {
        $channels = array_map(
            static function (string $pair): float {
                $value = hexdec($pair) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(substr($hexColor, 1, 6), 2),
        );

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        // #1B2430 (ink-900) has a relative luminance of about 0.017.
        $contrastWithInk = ($luminance + 0.05) / (0.017 + 0.05);
        $contrastWithWhite = 1.05 / ($luminance + 0.05);

        return $contrastWithInk >= $contrastWithWhite ? '#1B2430' : '#FFFFFF';
    }
}
