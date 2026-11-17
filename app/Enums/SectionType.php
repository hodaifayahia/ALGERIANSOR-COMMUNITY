<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

/**
 * Section types of the public section builder (Phase 3 contract §3.2, ADR P3-B). A case maps by name to a PHP
 * presenter, a Filament form class and a Vue component; missing classes fall back to the generic ones.
 */
enum SectionType: string implements HasLabel
{
    use HasTranslatedLabel;

    case Hero = 'hero';
    case WhoWeAre = 'who_we_are';
    case Partnership = 'partnership';
    case FeatureTour = 'feature_tour';
    case Audiences = 'audiences';
    case HowItWorks = 'how_it_works';
    case LiveImpact = 'live_impact';
    case FeaturedNow = 'featured_now';
    case AppShowcase = 'app_showcase';
    case FinalCta = 'final_cta';
    case ValuesBlock = 'values_block';
    case Pillars = 'pillars';
    case PageHero = 'page_hero';
    case UseCases = 'use_cases';
    case Benefits = 'benefits';
    case RichText = 'rich_text';
    case Testimonials = 'testimonials';
    case Partners = 'partners';
    case Team = 'team';
    case MediaMentions = 'media_mentions';
    case Faq = 'faq';
    case StoryTimeline = 'story_timeline';
    case MissionVisionValues = 'mission_vision_values';
    case AsrConcept = 'asr_concept';
    case Agreement = 'agreement';
    case AppDownload = 'app_download';
    case InstallGuide = 'install_guide';
    case AppRequirements = 'app_requirements';
    case AppPermissions = 'app_permissions';
    case AppReleases = 'app_releases';
    case AppTroubleshooting = 'app_troubleshooting';
    case ImpactReports = 'impact_reports';
    case BrandAssets = 'brand_assets';
    case BrandColors = 'brand_colors';
    case OfficialDescriptions = 'official_descriptions';
    case PressPhotos = 'press_photos';
    case FactSheet = 'fact_sheet';
    case ContactForm = 'contact_form';
    case ContactDetails = 'contact_details';
    case NewsSocial = 'news_social';
    case NewsletterSignup = 'newsletter_signup';
    case PartnerApplicationForm = 'partner_application_form';

    /**
     * Pages the type may be added to (contract §3.2; rich_text, final_cta, newsletter_signup and faq: every page).
     *
     * @return list<PublicPageKey>
     */
    public function allowedPages(): array
    {
        $forAudiences = [PublicPageKey::ForStudents, PublicPageKey::ForTeachers, PublicPageKey::ForPartners];

        return match ($this) {
            self::RichText, self::FinalCta, self::NewsletterSignup, self::Faq => PublicPageKey::cases(),
            self::PageHero => array_values(array_filter(
                PublicPageKey::cases(),
                static fn (PublicPageKey $page): bool => $page !== PublicPageKey::Home,
            )),
            self::Hero, self::WhoWeAre, self::Partnership, self::Audiences, self::FeaturedNow,
            self::MediaMentions, self::NewsSocial => [PublicPageKey::Home],
            self::FeatureTour => [PublicPageKey::Home, PublicPageKey::ForStudents, PublicPageKey::ForTeachers],
            self::HowItWorks => [PublicPageKey::Home, ...$forAudiences],
            self::LiveImpact => [PublicPageKey::Home, PublicPageKey::Impact],
            self::AppShowcase => [PublicPageKey::Home, PublicPageKey::App],
            self::ValuesBlock, self::Team => [PublicPageKey::Home, PublicPageKey::About],
            self::Pillars, self::StoryTimeline, self::MissionVisionValues, self::AsrConcept,
            self::Agreement => [PublicPageKey::About],
            self::UseCases, self::Benefits => $forAudiences,
            self::Testimonials => [PublicPageKey::Home, ...$forAudiences],
            self::Partners => [PublicPageKey::Home, PublicPageKey::About, PublicPageKey::ForPartners],
            self::AppDownload, self::InstallGuide, self::AppRequirements, self::AppPermissions, self::AppReleases,
            self::AppTroubleshooting => [PublicPageKey::App],
            self::ImpactReports => [PublicPageKey::Impact],
            self::BrandAssets, self::BrandColors, self::OfficialDescriptions, self::PressPhotos,
            self::FactSheet => [PublicPageKey::MediaKit],
            self::ContactForm => [PublicPageKey::Contact],
            self::ContactDetails => [PublicPageKey::Contact, PublicPageKey::MediaKit],
            self::PartnerApplicationForm => [PublicPageKey::ForPartners],
        };
    }

    public function isAllowedOn(PublicPageKey $page): bool
    {
        return in_array($page, $this->allowedPages(), true);
    }

    /**
     * Pinned types keep `sort_order` 0 and cannot be moved, hidden or deleted (ADR P3-C: the hero carries the h1).
     */
    public function isPinned(): bool
    {
        return $this === self::Hero;
    }

    public function isHideable(): bool
    {
        return ! $this->isPinned();
    }

    /**
     * Only rich_text may appear more than once on a page (anchors get `-2`, `-3`… suffixes).
     */
    public function isRepeatable(): bool
    {
        return $this === self::RichText;
    }

    /**
     * Vue component name in resources/js/components/sections, e.g. `WhoWeAreSection`.
     */
    public function component(): string
    {
        return Str::studly($this->value).'Section';
    }

    /**
     * Presenter class by convention (it may not exist yet: SectionRegistry falls back to FallbackPresenter).
     */
    public function presenterClass(): string
    {
        return 'App\\Support\\PublicSite\\Sections\\Presenters\\'.Str::studly($this->value).'Presenter';
    }

    /**
     * Filament form class by convention (it may not exist yet: SectionRegistry falls back to GenericSectionForm).
     */
    public function formClass(): string
    {
        return 'App\\Filament\\Admin\\Resources\\PublicPages\\Sections\\'.Str::studly($this->value).'SectionForm';
    }

    /**
     * Media collections of a section of this type (contract §2.2).
     *
     * @return list<string>
     */
    public function mediaCollections(): array
    {
        return match ($this) {
            self::Hero => ['video', 'poster', 'captions', 'images'],
            self::ImpactReports => ['reports'],
            self::PressPhotos => ['photos'],
            default => [],
        };
    }

    /**
     * Image collections among mediaCollections() (raster only, private originals, public conversions).
     *
     * @return list<string>
     */
    public function imageCollections(): array
    {
        return match ($this) {
            self::Hero => ['poster', 'images'],
            self::PressPhotos => ['photos'],
            default => [],
        };
    }

    /**
     * The anchor of the first section of this type on a page: the kebab case of the value.
     */
    public function defaultAnchor(): string
    {
        return str_replace('_', '-', $this->value);
    }

    /**
     * Seeded empty behaviour (contract §3.4): live sections without data explain themselves, the others hide.
     */
    public function defaultEmptyBehaviour(): SectionEmptyBehaviour
    {
        return match ($this) {
            self::LiveImpact, self::FeaturedNow, self::NewsSocial, self::Testimonials, self::Partners => SectionEmptyBehaviour::EmptyState,
            default => SectionEmptyBehaviour::Hide,
        };
    }
}
