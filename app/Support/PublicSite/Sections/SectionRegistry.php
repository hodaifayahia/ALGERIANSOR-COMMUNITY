<?php

namespace App\Support\PublicSite\Sections;

use App\Enums\SectionType;
use App\Filament\Admin\Resources\PublicPages\Sections\GenericSectionForm;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Support\PublicSite\Sections\Presenters\FallbackPresenter;
use Throwable;

/**
 * Convention-based lookup of a section type's presenter, admin form and related admin resource (contract P3-B):
 * classes named after the type are used when they exist, the generic ones otherwise, so tracks never edit a shared
 * registry file.
 */
class SectionRegistry
{
    /**
     * Section type value => admin resource whose records feed the section (for preview hints). Names, not `::class`:
     * the track resources may not exist yet, and adminUrl() checks class_exists().
     *
     * @var array<string, string>
     */
    private const array RESOURCES = [
        'testimonials' => 'App\\Filament\\Admin\\Resources\\Testimonials\\TestimonialResource',
        'team' => 'App\\Filament\\Admin\\Resources\\TeamMembers\\TeamMemberResource',
        'media_mentions' => 'App\\Filament\\Admin\\Resources\\MediaMentions\\MediaMentionResource',
        'faq' => 'App\\Filament\\Admin\\Resources\\FaqItems\\FaqItemResource',
        'partners' => 'App\\Filament\\Admin\\Resources\\Organizations\\OrganizationResource',
        'app_download' => 'App\\Filament\\Admin\\Resources\\AppReleases\\AppReleaseResource',
        'app_releases' => 'App\\Filament\\Admin\\Resources\\AppReleases\\AppReleaseResource',
        'app_showcase' => 'App\\Filament\\Admin\\Resources\\AppReleases\\AppReleaseResource',
    ];

    public function presenterFor(SectionType $type): SectionPresenter
    {
        $class = $type->presenterClass();

        if (class_exists($class) && is_subclass_of($class, SectionPresenter::class)) {
            return app($class);
        }

        return app(FallbackPresenter::class);
    }

    /**
     * @return class-string<SectionForm>
     */
    public function formFor(SectionType $type): string
    {
        $class = $type->formClass();

        if (class_exists($class) && is_subclass_of($class, SectionForm::class)) {
            return $class;
        }

        return GenericSectionForm::class;
    }

    /**
     * The admin index URL of the records that feed the section, or null.
     */
    public function adminUrl(SectionType $type): ?string
    {
        $resource = self::RESOURCES[$type->value] ?? null;

        if ($resource === null || ! class_exists($resource)) {
            return null;
        }

        try {
            return $resource::getUrl('index', panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }
}
