<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->inGroup('homepage', function (SettingsBlueprint $blueprint): void {
            $blueprint->add('hero_title', [
                'ar' => 'اجعل المسؤولية الاجتماعية ممارسةً يومية',
                'fr' => 'Faites de la responsabilité sociale une pratique quotidienne',
                'en' => 'Make social responsibility an everyday practice',
            ]);
            $blueprint->add('hero_subtitle', [
                'ar' => 'اكتشف المبادرات، وانضمّ إلى مجتمع فاعل، واعمل في الميدان، ونَل اعترافًا موثَّقًا بأثرك؛ بشراكة بين جامعة غرداية ومجتمع ALGERIANSOR.',
                'fr' => 'Découvrez des initiatives, rejoignez une communauté engagée, agissez sur le terrain et obtenez une reconnaissance vérifiée de votre impact, grâce au partenariat entre l’Université de Ghardaïa et ALGERIANSOR COMMUNITY.',
                'en' => 'Discover initiatives, join an engaged community, act on the ground and earn verified recognition for your impact, through a partnership between the University of Ghardaïa and ALGERIANSOR COMMUNITY.',
            ]);
            $blueprint->add('hero_primary_cta', [
                'ar' => 'انضمّ بصفتك طالبًا',
                'fr' => 'Rejoindre en tant qu’étudiant',
                'en' => 'Join as a student',
            ]);
            $blueprint->add('hero_secondary_cta', [
                'ar' => 'استكشف المبادرات',
                'fr' => 'Explorer les initiatives',
                'en' => 'Explore initiatives',
            ]);
            $blueprint->add('show_values_block', true);
            $blueprint->add('show_live_counters', true);
        });
    }

    public function down(): void
    {
        foreach (['hero_title', 'hero_subtitle', 'hero_primary_cta', 'hero_secondary_cta', 'show_values_block', 'show_live_counters'] as $property) {
            $this->migrator->deleteIfExists('homepage.'.$property);
        }
    }
};
