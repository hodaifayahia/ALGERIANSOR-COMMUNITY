<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The section-builder pages of the public site (Phase 3 contract §2.1, §3.3). Each key has one `public_pages` row,
 * a localized route (Arabic unprefixed, `/fr/…`, `/en/…`) and a seeded list of default sections.
 */
enum PublicPageKey: string implements HasLabel
{
    use HasTranslatedLabel;

    case Home = 'home';
    case About = 'about';
    case App = 'app';
    case ForStudents = 'for_students';
    case ForTeachers = 'for_teachers';
    case ForPartners = 'for_partners';
    case Impact = 'impact';
    case MediaKit = 'media_kit';
    case Contact = 'contact';

    /**
     * The URL path without the locale prefix ('' for the home page).
     */
    public function path(): string
    {
        return match ($this) {
            self::Home => '',
            self::About => 'about',
            self::App => 'app',
            self::ForStudents => 'for-students',
            self::ForTeachers => 'for-teachers',
            self::ForPartners => 'for-partners',
            self::Impact => 'impact',
            self::MediaKit => 'media-kit',
            self::Contact => 'contact',
        };
    }

    /**
     * The route name of the Arabic route (`fr.` / `en.` prefixed for the other locales).
     */
    public function routeName(): string
    {
        return match ($this) {
            self::Home => 'home',
            self::About => 'about',
            self::App => 'app',
            self::ForStudents => 'for-students',
            self::ForTeachers => 'for-teachers',
            self::ForPartners => 'for-partners',
            self::Impact => 'impact',
            self::MediaKit => 'media-kit',
            self::Contact => 'contact',
        };
    }

    /**
     * Seeded section order of the page (contract §3.3). Visibility of the seeded rows is decided by the seeder.
     *
     * @return list<SectionType>
     */
    public function defaultSections(): array
    {
        return match ($this) {
            self::Home => [
                SectionType::Hero,
                SectionType::WhoWeAre,
                SectionType::Partnership,
                SectionType::FeatureTour,
                SectionType::Audiences,
                SectionType::HowItWorks,
                SectionType::LiveImpact,
                SectionType::FeaturedNow,
                SectionType::AppShowcase,
                SectionType::Testimonials,
                SectionType::Partners,
                SectionType::Team,
                SectionType::MediaMentions,
                SectionType::NewsSocial,
                SectionType::Faq,
                SectionType::FinalCta,
                SectionType::ValuesBlock,
            ],
            self::About => [
                SectionType::PageHero,
                SectionType::AsrConcept,
                SectionType::StoryTimeline,
                SectionType::MissionVisionValues,
                SectionType::Pillars,
                SectionType::Team,
                SectionType::Partners,
                SectionType::Agreement,
                SectionType::ValuesBlock,
                SectionType::FinalCta,
            ],
            self::App => [
                SectionType::PageHero,
                SectionType::AppDownload,
                SectionType::AppShowcase,
                SectionType::InstallGuide,
                SectionType::AppRequirements,
                SectionType::AppPermissions,
                SectionType::AppReleases,
                SectionType::AppTroubleshooting,
                SectionType::Faq,
                SectionType::FinalCta,
            ],
            self::ForStudents, self::ForTeachers => [
                SectionType::PageHero,
                SectionType::UseCases,
                SectionType::Benefits,
                SectionType::HowItWorks,
                SectionType::FeatureTour,
                SectionType::Testimonials,
                SectionType::Faq,
                SectionType::FinalCta,
            ],
            self::ForPartners => [
                SectionType::PageHero,
                SectionType::UseCases,
                SectionType::Benefits,
                SectionType::HowItWorks,
                SectionType::Partners,
                SectionType::Testimonials,
                SectionType::PartnerApplicationForm,
                SectionType::Faq,
                SectionType::FinalCta,
            ],
            self::Impact => [
                SectionType::PageHero,
                SectionType::LiveImpact,
                SectionType::RichText,
                SectionType::ImpactReports,
                SectionType::FinalCta,
            ],
            self::MediaKit => [
                SectionType::PageHero,
                SectionType::OfficialDescriptions,
                SectionType::BrandAssets,
                SectionType::BrandColors,
                SectionType::PressPhotos,
                SectionType::FactSheet,
                SectionType::ContactDetails,
            ],
            self::Contact => [
                SectionType::PageHero,
                SectionType::ContactForm,
                SectionType::ContactDetails,
                SectionType::Faq,
            ],
        };
    }

    /**
     * schema.org type of the page's WebPage node.
     */
    public function schemaType(): string
    {
        return match ($this) {
            self::About => 'AboutPage',
            self::Contact => 'ContactPage',
            default => 'WebPage',
        };
    }

    public function sitemapPriority(): string
    {
        return match ($this) {
            self::Home => '1.0',
            self::ForStudents, self::ForTeachers, self::ForPartners => '0.8',
            default => '0.6',
        };
    }

    public function changeFrequency(): string
    {
        return match ($this) {
            self::Home, self::Impact => 'daily',
            default => 'weekly',
        };
    }
}
