<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->inGroup('general', function (SettingsBlueprint $blueprint): void {
            $blueprint->add('site_name', [
                'ar' => 'منصة المسؤولية الاجتماعية الجزائرية',
                'fr' => 'Plateforme de la Responsabilité Sociale Algérienne',
                'en' => 'Algerian Social Responsibility Platform',
            ]);
            $blueprint->add('site_short_name', [
                'ar' => 'ASR',
                'fr' => 'ASR',
                'en' => 'ASR',
            ]);
            $blueprint->add('tagline', [
                'ar' => 'تعلَّمها، عِشها، أثبِتها',
                'fr' => 'Apprendre, vivre, prouver',
                'en' => 'Learn it, live it, prove it',
            ]);
            $blueprint->add('contact_email', null);
            $blueprint->add('contact_phone', null);
            $blueprint->add('address', [
                'ar' => 'جامعة غرداية، غرداية 47000، الجزائر',
                'fr' => 'Université de Ghardaïa, Ghardaïa 47000, Algérie',
                'en' => 'University of Ghardaïa, Ghardaïa 47000, Algeria',
            ]);
            $blueprint->add('social_links', [
                'email' => null,
                'youtube' => null,
                'facebook' => null,
                'x' => null,
                'instagram' => null,
                'tiktok' => null,
            ]);
            $blueprint->add('logo_light_path', null);
            $blueprint->add('logo_dark_path', null);
            $blueprint->add('favicon_path', null);
        });
    }

    public function down(): void
    {
        foreach (['site_name', 'site_short_name', 'tagline', 'contact_email', 'contact_phone', 'address', 'social_links', 'logo_light_path', 'logo_dark_path', 'favicon_path'] as $property) {
            $this->migrator->deleteIfExists('general.'.$property);
        }
    }
};
