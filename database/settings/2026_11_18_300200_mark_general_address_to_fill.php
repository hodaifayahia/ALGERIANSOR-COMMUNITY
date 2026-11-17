<?php

use App\Settings\GeneralSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The programme office address is a `[TO FILL]` fact of the company-profile manifest (`contact.address` →
 * `general.address`, required for production, owner decision 0.3.7), but the Phase 1 settings migration seeded a
 * generic university address that the owner never gave. While the stored value is still that Phase 1 text, it becomes
 * the manifest's placeholder (GeneralSettings::defaults()): the public site then hides it outside the placeholder
 * environments and `asr:content-check` blocks the deploy until the owner fills it. Any edited value is kept (an owner
 * who confirms the old text types it again).
 */
return new class extends SettingsMigration
{
    /**
     * The address seeded by 2026_11_16_100100_create_general_settings (a snapshot: never read it from the class).
     *
     * @var array<string, string>
     */
    public const array PHASE_1_ADDRESS = [
        'ar' => 'جامعة غرداية، غرداية 47000، الجزائر',
        'fr' => 'Université de Ghardaïa, Ghardaïa 47000, Algérie',
        'en' => 'University of Ghardaïa, Ghardaïa 47000, Algeria',
    ];

    public function up(): void
    {
        $this->replace(self::PHASE_1_ADDRESS, GeneralSettings::defaults()['address']);
    }

    public function down(): void
    {
        $this->replace(GeneralSettings::defaults()['address'], self::PHASE_1_ADDRESS);
    }

    /**
     * Stores `$to` only while `general.address` still holds exactly `$from` (whatever the order of the locales).
     *
     * @param  array<string, string>  $from
     * @param  array<string, string>  $to
     */
    private function replace(array $from, array $to): void
    {
        if (! $this->migrator->exists('general.address')) {
            return;
        }

        $this->migrator->update('general.address', function (mixed $address) use ($from, $to): mixed {
            // The database repository decodes JSON objects as stdClass.
            $stored = is_object($address) ? (array) $address : $address;

            if (! is_array($stored)) {
                return $address;
            }

            ksort($stored);
            ksort($from);

            return $stored === $from ? $to : $address;
        });
    }
};
