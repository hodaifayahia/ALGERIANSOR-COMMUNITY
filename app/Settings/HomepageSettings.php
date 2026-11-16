<?php

namespace App\Settings;

/**
 * Public homepage copy and blocks (group `homepage`).
 */
class HomepageSettings extends AsrSettings
{
    /** @var array<string, string> */
    public array $hero_title;

    /** @var array<string, string> */
    public array $hero_subtitle;

    /** @var array<string, string> */
    public array $hero_primary_cta;

    /** @var array<string, string> */
    public array $hero_secondary_cta;

    /** Show the Qur'anic verse / hadith values block. */
    public bool $show_values_block;

    /** Show the animated live counters in the hero. */
    public bool $show_live_counters;

    public static function group(): string
    {
        return 'homepage';
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'hero_title' => [
                'ar' => 'اجعل المسؤولية الاجتماعية ممارسةً يومية',
                'fr' => 'Faites de la responsabilité sociale une pratique quotidienne',
                'en' => 'Make social responsibility an everyday practice',
            ],
            'hero_subtitle' => [
                'ar' => 'اكتشف المبادرات، وانضمّ إلى مجتمع فاعل، واعمل في الميدان، ونَل اعترافًا موثَّقًا بأثرك؛ بشراكة بين جامعة غرداية ومجتمع ALGERIANSOR.',
                'fr' => 'Découvrez des initiatives, rejoignez une communauté engagée, agissez sur le terrain et obtenez une reconnaissance vérifiée de votre impact, grâce au partenariat entre l’Université de Ghardaïa et ALGERIANSOR COMMUNITY.',
                'en' => 'Discover initiatives, join an engaged community, act on the ground and earn verified recognition for your impact, through a partnership between the University of Ghardaïa and ALGERIANSOR COMMUNITY.',
            ],
            'hero_primary_cta' => [
                'ar' => 'انضمّ بصفتك طالبًا',
                'fr' => 'Rejoindre en tant qu’étudiant',
                'en' => 'Join as a student',
            ],
            'hero_secondary_cta' => [
                'ar' => 'استكشف المبادرات',
                'fr' => 'Explorer les initiatives',
                'en' => 'Explore initiatives',
            ],
            'show_values_block' => true,
            'show_live_counters' => true,
        ];
    }
}
