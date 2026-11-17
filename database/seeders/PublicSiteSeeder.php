<?php

namespace Database\Seeders;

use App\Enums\ContactCategory;
use App\Enums\FaqCategory;
use App\Enums\PartnerTier;
use App\Enums\PublicChart;
use App\Enums\PublicMetric;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Enums\TeamGroup;
use App\Enums\TestimonialAudience;
use App\Models\Faculty;
use App\Models\FaqItem;
use App\Models\Institution;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Settings\CompanyProfileSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Partners\AgreementRegistry;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\SiteImageCatalog;
use Database\Seeders\Support\SeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Essential public-site rows (Phase 3 contract §12), in every environment. Idempotent and never overwrites admin
 * edits: pages are created only when missing, default sections only for pages without sections, site images per
 * missing catalogue key, FAQ items and team placeholders only while their tables are empty, the ASR agreement (the
 * registry's primary agreement, from the manifest) only while the registry has none (ADR P8-E).
 *
 * Copy comes from the owner-approved content files (database/data/landing/*.json); company facts stay CMS fields
 * seeded with `[TO FILL: …]` placeholders (owner decision 0.3.7). Demo showcase data is never inserted (ADR P3-D).
 * Runs with the activity log off and unrestricted (Phase 2 seeding rule).
 */
class PublicSiteSeeder extends Seeder
{
    /**
     * Sections seeded hidden (contract §3.3).
     *
     * @var array<string, list<SectionType>>
     */
    private const array HIDDEN = [
        'home' => [SectionType::Team, SectionType::ValuesBlock],
    ];

    /**
     * @var array<string, mixed>
     */
    private array $landing = [];

    /**
     * @var array<string, mixed>
     */
    private array $audiences = [];

    public function run(): void
    {
        $this->landing = SeedData::load('landing/landing-copy.json');
        $this->audiences = SeedData::load('landing/for-audiences.json');

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            CurrentInstitution::instance()->runUnrestricted(function (): void {
                DB::transaction(function (): void {
                    foreach (PublicPageKey::cases() as $key) {
                        $page = $this->seedPage($key);

                        if (! $page->sections()->exists()) {
                            $this->seedSections($page);
                        }
                    }

                    $this->seedSiteImages();
                    $this->seedFaq();
                    $this->seedTeamPlaceholders();
                    // The ASR agreement (ADR P8-E): the registry's primary agreement, from the manifest when missing.
                    app(AgreementRegistry::class)->ensurePrimaryFromManifest();
                });

                $this->fillLeadFaculty();
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }
    }

    protected function seedPage(PublicPageKey $key): PublicPage
    {
        $page = PublicPage::query()->where('key', $key->value)->first();

        if ($page !== null) {
            return $page;
        }

        return PublicPage::query()->create([
            'key' => $key,
            'meta_title' => $this->t("seo.{$key->value}.title"),
            'meta_description' => $this->t("seo.{$key->value}.description"),
            'is_indexable' => true,
        ]);
    }

    protected function seedSections(PublicPage $page): void
    {
        $order = 0;
        $first = true;

        foreach ($page->key->defaultSections() as $type) {
            $defaults = $this->sectionDefaults($page->key, $type);

            PageSection::query()->create([
                'public_page_id' => $page->getKey(),
                'type' => $type,
                'anchor' => $defaults['anchor'] ?? $type->defaultAnchor(),
                'sort_order' => $type->isPinned() ? 0 : ++$order,
                'is_visible' => ! in_array($type, self::HIDDEN[$page->key->value] ?? [], true),
                'heading' => $defaults['heading'] ?? null,
                'intro' => $defaults['intro'] ?? null,
                'seo_summary' => $first ? $this->t("seo.{$page->key->value}.description") : null,
                'content' => $this->withoutNulls($defaults['content'] ?? []),
                'options' => ($defaults['options'] ?? []) !== [] ? $defaults['options'] : null,
                'empty_behaviour' => $type->defaultEmptyBehaviour(),
            ]);

            $first = false;
        }
    }

    /**
     * Heading, intro, content and options of a seeded section (contract §3.2).
     *
     * @return array{heading?: array<string, string>|null, intro?: array<string, string>|null, content?: array<string, mixed>, options?: array<string, mixed>, anchor?: string}
     */
    protected function sectionDefaults(PublicPageKey $page, SectionType $type): array
    {
        $audience = $this->audienceKey($page);

        return match ($type) {
            SectionType::Hero => $this->hero(),
            SectionType::WhoWeAre => $this->fromLanding('who_we_are', ['mission_label', 'vision_label', 'values_heading', 'story_heading', 'about_link']),
            SectionType::Partnership => $this->partnership(),
            SectionType::FeatureTour => $this->featureTour($page),
            SectionType::Audiences => $this->merge($this->fromLanding('audiences'), [
                'content' => ['cards' => $this->withImages($this->value('audiences.cards'))],
            ]),
            SectionType::HowItWorks => $this->howItWorks($audience),
            SectionType::LiveImpact => $this->merge($this->fromLanding('impact'), ['options' => [
                'metrics' => $page === PublicPageKey::Home
                    ? [PublicMetric::Members->value, PublicMetric::VerifiedHours->value, PublicMetric::InitiativesCompleted->value, PublicMetric::Beneficiaries->value, PublicMetric::Partners->value]
                    : PublicMetric::values(),
                'charts' => PublicChart::values(),
                'show_report_link' => $page === PublicPageKey::Home,
            ]]),
            SectionType::FeaturedNow => $this->merge($this->fromLanding('featured_now'), ['options' => [
                'show_events' => true,
                'show_opportunities' => true,
                'show_story' => true,
                'limit' => 3,
            ]]),
            SectionType::AppShowcase => $this->appShowcase(),
            SectionType::FinalCta => $this->finalCta($audience),
            SectionType::ValuesBlock => ['heading' => $this->t('pages.about.sections.values_block')],
            SectionType::Pillars => $this->merge($this->fromLanding('pillars', ['items']), $this->aboutHeading($page, 'pillars')),
            SectionType::PageHero => $this->pageHero($page, $audience),
            SectionType::UseCases => $audience === null ? [] : [
                'heading' => $this->ta("{$audience}.use_cases.heading"),
                'intro' => $this->ta("{$audience}.use_cases.intro"),
                'content' => ['items' => $this->withImages($this->audienceValue("{$audience}.use_cases.items"))],
            ],
            SectionType::Benefits => $audience === null ? [] : [
                'heading' => $this->ta("{$audience}.benefits.heading"),
                'content' => ['items' => $this->list($this->audienceValue("{$audience}.benefits.items"))],
            ],
            SectionType::RichText => [
                'heading' => $this->t('pages.impact.method_heading'),
                'content' => ['body' => $this->t('pages.impact.method_text')],
            ],
            SectionType::Testimonials => $this->testimonials($page, $audience),
            SectionType::Partners => $this->merge($this->fromLanding('partners'), $this->aboutHeading($page, 'partners'), ['options' => [
                'tiers' => PartnerTier::values(),
                'show_agreements' => true,
                'show_become_partner' => true,
            ]]),
            SectionType::Team => $this->merge($this->fromLanding('team'), $this->aboutHeading($page, 'team'), ['options' => [
                'groups' => TeamGroup::values(),
            ]]),
            SectionType::MediaMentions => $this->merge($this->fromLanding('media'), ['options' => ['limit' => 6]]),
            SectionType::Faq => $this->merge($this->fromLanding('faq'), ['options' => [
                'categories' => $this->faqCategories($page),
                'show_more_link' => true,
            ]]),
            SectionType::StoryTimeline => [
                'heading' => $this->t('pages.about.sections.story'),
                'content' => [
                    'story_heading' => $this->t('pages.about.sections.story'),
                    'timeline_heading' => $this->t('pages.about.sections.timeline'),
                ],
            ],
            SectionType::MissionVisionValues => [
                'heading' => $this->t('pages.about.sections.mission_vision_values'),
                'content' => [
                    'mission_label' => $this->t('who_we_are.mission_label'),
                    'vision_label' => $this->t('who_we_are.vision_label'),
                    'values_heading' => $this->t('who_we_are.values_heading'),
                ],
            ],
            SectionType::AsrConcept => ['heading' => $this->t('pages.about.sections.concept')],
            SectionType::Agreement => ['heading' => $this->t('pages.about.sections.agreement')],
            SectionType::AppDownload => ['heading' => $this->t('pages.app.heading')],
            SectionType::InstallGuide => [
                'heading' => $this->t('pages.app.install_heading'),
                'content' => ['steps' => $this->list($this->value('pages.app.install_steps'))],
            ],
            SectionType::AppRequirements => [
                'heading' => $this->t('pages.app.requirements_heading'),
                'content' => ['items' => $this->list($this->value('pages.app.requirements'))],
            ],
            SectionType::AppPermissions => [
                'heading' => $this->t('pages.app.permissions_heading'),
                'content' => [
                    'items' => $this->list($this->value('pages.app.permissions')),
                    'note' => $this->t('pages.app.permissions_note'),
                ],
            ],
            SectionType::AppReleases => [
                'heading' => $this->t('pages.app.changelog_heading'),
                'options' => ['limit' => 10],
            ],
            SectionType::AppTroubleshooting => [
                'heading' => $this->t('pages.app.troubleshooting_heading'),
                'content' => ['items' => $this->list($this->value('pages.app.troubleshooting'))],
            ],
            SectionType::ImpactReports => ['heading' => $this->t('pages.impact.reports_heading')],
            SectionType::BrandAssets => [
                'heading' => $this->t('pages.media_kit.logos'),
                'content' => ['usage_note' => $this->t('pages.media_kit.logo_usage')],
            ],
            SectionType::BrandColors => ['heading' => $this->t('pages.media_kit.colors')],
            SectionType::OfficialDescriptions => ['heading' => $this->t('pages.media_kit.descriptions')],
            SectionType::PressPhotos => ['heading' => $this->t('pages.media_kit.team_photos')],
            SectionType::FactSheet => [
                'heading' => $this->t('pages.media_kit.fact_sheet'),
                'intro' => $this->t('pages.media_kit.fact_sheet_note'),
            ],
            SectionType::ContactForm => [
                'heading' => $this->t('pages.contact.heading'),
                'intro' => $this->t('pages.contact.intro'),
                'options' => ['categories' => ContactCategory::values()],
            ],
            SectionType::ContactDetails => $page === PublicPageKey::MediaKit
                ? [
                    'heading' => $this->t('pages.media_kit.press_contact'),
                    'content' => [
                        'map_heading' => $this->t('pages.contact.map_heading'),
                        'social_heading' => $this->t('pages.contact.social_heading'),
                    ],
                    'options' => ['press' => true],
                ]
                : [
                    'content' => [
                        'map_heading' => $this->t('pages.contact.map_heading'),
                        'social_heading' => $this->t('pages.contact.social_heading'),
                    ],
                    'options' => ['press' => false],
                ],
            SectionType::NewsSocial => $this->merge($this->fromLanding('news'), [
                'content' => [
                    'newsletter_heading' => $this->t('newsletter.heading'),
                    'newsletter_intro' => $this->t('newsletter.intro'),
                    'social_heading' => $this->t('social.heading'),
                    'social_intro' => $this->t('social.intro'),
                ],
                'options' => ['news_limit' => 3, 'show_latest_video' => true],
            ]),
            SectionType::NewsletterSignup => [
                'heading' => $this->t('newsletter.heading'),
                'intro' => $this->t('newsletter.intro'),
                'options' => ['source' => $page->value],
            ],
            SectionType::PartnerApplicationForm => [
                'anchor' => is_string($this->audienceValue('partners.form.anchor')) ? $this->audienceValue('partners.form.anchor') : 'apply',
                'heading' => $this->ta('partners.form.heading'),
                'intro' => $this->ta('partners.form.intro'),
            ],
        };
    }

    /**
     * @return array{heading: null, content: array<string, mixed>, options: array<string, mixed>}
     */
    protected function hero(): array
    {
        $variantA = [
            'headline' => $this->t('hero.headline'),
            'explanation' => $this->t('hero.explanation'),
            'primary_cta' => $this->t('hero.primary_cta'),
        ];

        return [
            'heading' => null,
            'content' => [
                'eyebrow' => $this->t('hero.eyebrow'),
                'variants' => [
                    'a' => $variantA,
                    'b' => [...$variantA, 'headline' => $this->t('hero.headline_variant_b')],
                ],
                'promise' => $this->t('hero.promise'),
                'primary_cta_signed_in' => $this->t('hero.primary_cta_signed_in'),
                'secondary_cta' => $this->t('hero.secondary_cta'),
                'secondary_cta_prerelease' => $this->t('hero.secondary_cta_prerelease'),
                'video_label' => $this->t('hero.video_label'),
            ],
            'options' => [
                'show_counters' => true,
                'counter_metrics' => [PublicMetric::Members->value, PublicMetric::VerifiedHours->value, PublicMetric::InitiativesCompleted->value, PublicMetric::Partners->value],
                'mockup_screens' => ['feed', 'qr_ticket', 'hours_logging'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function partnership(): array
    {
        return $this->merge($this->fromLanding('partnership', ['diagram_label', 'parties']), [
            'content' => [
                'agreement_label' => $this->t('partnership.agreement.label'),
                'agreement_link' => $this->t('partnership.agreement.link'),
            ],
            'options' => ['show_agreement_badge' => true],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function featureTour(PublicPageKey $page): array
    {
        $tabKeys = match ($page) {
            PublicPageKey::ForStudents => ['community', 'events', 'initiatives_hours', 'projects_srfp', 'mfi', 'talents', 'badges_certificates'],
            PublicPageKey::ForTeachers => ['community', 'events', 'initiatives_hours', 'projects_srfp', 'academy', 'messages'],
            default => null,
        };

        return $this->merge($this->fromLanding('feature_tour', ['tablist_label', 'tabs']), [
            'options' => ['tab_keys' => $tabKeys],
        ]);
    }

    /**
     * Home: the landing steps with the explainer video; audience pages: their own steps, without video.
     *
     * @return array<string, mixed>
     */
    protected function howItWorks(?string $audience): array
    {
        if ($audience === null) {
            return $this->merge($this->fromLanding('how_it_works', ['steps']), [
                'content' => ['video_heading' => $this->t('how_it_works.video.heading')],
                'options' => ['show_video' => true],
            ]);
        }

        $steps = [];

        foreach ($this->list($this->audienceValue("{$audience}.steps.items")) as $index => $step) {
            $steps[] = ['key' => is_string($step['key'] ?? null) ? $step['key'] : 'step_'.($index + 1), ...$step];
        }

        return [
            'heading' => $this->ta("{$audience}.steps.heading"),
            'content' => ['steps' => $steps],
            'options' => ['show_video' => false],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function appShowcase(): array
    {
        $screens = [];

        foreach ((array) $this->value('app_showcase.screens') as $key => $label) {
            $screens[] = ['key' => (string) $key, 'label' => $label];
        }

        return $this->merge($this->fromLanding('app_showcase', ['advantages_heading', 'advantages', 'prerelease']), [
            'content' => ['screens' => $screens],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function finalCta(?string $audience): array
    {
        if ($audience === null) {
            return [
                'heading' => $this->t('final_cta.heading'),
                'content' => [
                    'text' => $this->t('final_cta.text'),
                    'join' => $this->t('final_cta.join'),
                    'download' => $this->t('final_cta.download'),
                    'download_prerelease' => $this->t('final_cta.download_prerelease'),
                    'contact' => $this->t('final_cta.contact'),
                    'primary_href' => '/register',
                    'secondary_label' => null,
                    'secondary_href' => null,
                ],
            ];
        }

        return [
            'heading' => $this->ta("{$audience}.cta.heading"),
            'content' => [
                'text' => $this->ta("{$audience}.cta.text"),
                'join' => $this->ta("{$audience}.cta.button"),
                'primary_href' => $this->audienceString("{$audience}.cta.button_href"),
                'secondary_label' => $this->ta("{$audience}.cta.secondary"),
                'secondary_href' => $this->audienceString("{$audience}.cta.secondary_href"),
                'download' => null,
                'download_prerelease' => null,
                'contact' => null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function pageHero(PublicPageKey $page, ?string $audience): array
    {
        if ($audience === null) {
            return [
                'heading' => $this->t("pages.{$page->value}.heading"),
                'intro' => $this->t("pages.{$page->value}.intro"),
            ];
        }

        $image = $this->audienceString("{$audience}.hero.image");

        return [
            'heading' => $this->ta("{$audience}.hero.headline"),
            'intro' => $this->ta("{$audience}.hero.intro"),
            'content' => [
                'eyebrow' => $this->ta("{$audience}.hero.eyebrow"),
                'primary_cta' => $this->ta("{$audience}.hero.primary_cta"),
                'primary_href' => $this->audienceString("{$audience}.hero.primary_href"),
                'secondary_cta' => $this->ta("{$audience}.hero.secondary_cta"),
                'secondary_href' => $this->audienceString("{$audience}.hero.secondary_href"),
                'image' => $image !== null ? $this->imageKey($image) : null,
                'note' => $this->ta("{$audience}.hero.approval_note"),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function testimonials(PublicPageKey $page, ?string $audience): array
    {
        $audiences = match ($page) {
            PublicPageKey::ForStudents => [TestimonialAudience::Student->value, TestimonialAudience::Alumni->value],
            PublicPageKey::ForTeachers => [TestimonialAudience::Teacher->value],
            PublicPageKey::ForPartners => [TestimonialAudience::Partner->value],
            default => null,
        };

        $base = $this->fromLanding('testimonials');

        if ($audience !== null) {
            $base['heading'] = $this->ta("{$audience}.testimonials.heading") ?? ($base['heading'] ?? null);
        }

        return $this->merge($base, ['options' => [
            'audiences' => $audiences,
            'limit' => 6,
            'show_consent_note' => true,
        ]]);
    }

    /**
     * @return list<string>|null
     */
    protected function faqCategories(PublicPageKey $page): ?array
    {
        return match ($page) {
            PublicPageKey::App => [FaqCategory::App->value],
            PublicPageKey::ForStudents => [FaqCategory::Students->value],
            PublicPageKey::ForTeachers => [FaqCategory::Teachers->value],
            PublicPageKey::ForPartners => [FaqCategory::Partners->value],
            PublicPageKey::Contact => [FaqCategory::General->value, FaqCategory::Privacy->value],
            default => null,
        };
    }

    /**
     * On /about, the about page's own heading for the section (pages.about.sections.<key>) when it exists.
     *
     * @return array<string, mixed>
     */
    protected function aboutHeading(PublicPageKey $page, string $key): array
    {
        $heading = $page === PublicPageKey::About ? $this->t("pages.about.sections.{$key}") : null;

        return $heading !== null ? ['heading' => $heading] : [];
    }

    /**
     * A landing-copy object as section defaults: heading, intro, `content.eyebrow` and the listed content keys.
     *
     * @param  list<string>  $contentKeys
     * @return array<string, mixed>
     */
    protected function fromLanding(string $object, array $contentKeys = []): array
    {
        $content = ['eyebrow' => $this->t("{$object}.eyebrow")];

        foreach ($contentKeys as $key) {
            $content[$key] = $this->value("{$object}.{$key}");
        }

        return [
            'heading' => $this->t("{$object}.heading"),
            'intro' => $this->t("{$object}.intro"),
            'content' => $content,
        ];
    }

    /**
     * Recursive merge of section defaults (later arrays win; `content` and `options` are merged key by key).
     *
     * @param  array<string, mixed>  ...$parts
     * @return array<string, mixed>
     */
    protected function merge(array ...$parts): array
    {
        $result = [];

        foreach ($parts as $part) {
            foreach ($part as $key => $value) {
                $result[$key] = in_array($key, ['content', 'options'], true) && is_array($value)
                    ? [...($result[$key] ?? []), ...$value]
                    : $value;
            }
        }

        return $result;
    }

    protected function audienceKey(PublicPageKey $page): ?string
    {
        return match ($page) {
            PublicPageKey::ForStudents => 'students',
            PublicPageKey::ForTeachers => 'teachers',
            PublicPageKey::ForPartners => 'partners',
            default => null,
        };
    }

    /**
     * Items of a list with their `image` names turned into site image keys (`placeholder.<name>`).
     *
     * @return list<array<string, mixed>>
     */
    protected function withImages(mixed $items): array
    {
        return array_map(function (array $item): array {
            if (is_string($item['image'] ?? null)) {
                $item['image'] = $this->imageKey($item['image']);
            }

            return $item;
        }, $this->list($items));
    }

    protected function imageKey(string $name): ?string
    {
        if (SiteImageCatalog::has($name)) {
            return $name;
        }

        return SiteImageCatalog::has('placeholder.'.$name) ? 'placeholder.'.$name : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function list(mixed $value): array
    {
        return array_values(array_filter(is_array($value) ? $value : [], is_array(...)));
    }

    /**
     * A translations object of landing-copy.json, or null.
     *
     * @return array<string, string>|null
     */
    protected function t(string $path): ?array
    {
        return $this->translations(data_get($this->landing, $path));
    }

    /**
     * A translations object of for-audiences.json, or null.
     *
     * @return array<string, string>|null
     */
    protected function ta(string $path): ?array
    {
        return $this->translations(data_get($this->audiences, $path));
    }

    protected function value(string $path): mixed
    {
        return data_get($this->landing, $path);
    }

    protected function audienceValue(string $path): mixed
    {
        return data_get($this->audiences, $path);
    }

    protected function audienceString(string $path): ?string
    {
        $value = data_get($this->audiences, $path);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array<string, string>|null
     */
    protected function translations(mixed $value): ?array
    {
        $translations = SeedData::translations($value);

        return $translations !== [] ? $translations : null;
    }

    /**
     * Content without top-level null keys (absent keys and null keys read the same through data_get()).
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>|null
     */
    protected function withoutNulls(array $content): ?array
    {
        $content = array_filter($content, static fn (mixed $value): bool => $value !== null);

        return $content !== [] ? $content : null;
    }

    /**
     * One row per catalogue key (no media: the default artwork is shown until an upload).
     */
    protected function seedSiteImages(): void
    {
        $existing = SiteImage::query()->pluck('key')->all();

        foreach (SiteImageCatalog::keys() as $key) {
            if (! in_array($key, $existing, true)) {
                SiteImage::query()->create(['key' => $key]);
            }
        }
    }

    /**
     * The owner-approved FAQ (database/data/landing/faq.json), only while the table is empty.
     */
    protected function seedFaq(): void
    {
        if (FaqItem::query()->exists()) {
            return;
        }

        $dataset = SeedData::load('landing/faq.json');

        foreach (SeedData::list($dataset['items'] ?? null) as $item) {
            $category = FaqCategory::tryFrom((string) ($item['group'] ?? ''));
            $question = SeedData::translations($item['question'] ?? null);
            $answer = SeedData::translations($item['answer'] ?? null);

            if ($category === null || ! isset($question['ar'], $answer['ar'])) {
                continue;
            }

            FaqItem::query()->create([
                'category' => $category,
                'question' => $question,
                'answer' => $answer,
                'sort_order' => (int) ($item['sort'] ?? 0),
                'is_published' => true,
            ]);
        }
    }

    /**
     * Unpublished placeholder rows of the team (manifest `team.*`), only while the table is empty.
     */
    protected function seedTeamPlaceholders(): void
    {
        if (TeamMember::query()->exists()) {
            return;
        }

        $groups = [
            'team.company_members.items' => TeamGroup::Community,
            'team.university_coordinators.items' => TeamGroup::University,
        ];
        $manifest = CompanyProfileManifest::data();

        foreach ($groups as $path => $group) {
            foreach (SeedData::list(data_get($manifest, $path)) as $item) {
                $role = SeedData::translations($item['role'] ?? null);

                if (! is_string($item['name_ar'] ?? null) || ! is_string($item['name_latin'] ?? null) || ! isset($role['ar'])) {
                    continue;
                }

                $bio = SeedData::translations($item['bio'] ?? null);

                TeamMember::query()->create([
                    'group' => $group,
                    'name_ar' => $item['name_ar'],
                    'name_latin' => $item['name_latin'],
                    'role' => $role,
                    'bio' => $bio !== [] ? $bio : null,
                    'linkedin_url' => null,
                    'photo_consent_at' => null,
                    'sort_order' => (int) ($item['sort'] ?? 0),
                    'is_published' => false,
                ]);
            }
        }
    }

    /**
     * On a fresh install the settings migration runs before the faculties exist: point the company profile at the
     * manifest's lead faculty once, while it is still unset.
     */
    protected function fillLeadFaculty(): void
    {
        $settings = CompanyProfileSettings::resolveSafely();
        $code = CompanyProfileManifest::leadFacultyCode();

        if ($settings === null || $code === null || $settings->university_lead_faculty_id !== null) {
            return;
        }

        $facultyId = Faculty::withoutInstitutionScope()
            ->where('institution_id', Institution::primaryId())
            ->where('code', $code)
            ->value('id');

        if ($facultyId === null) {
            return;
        }

        $settings->university_lead_faculty_id = (int) $facultyId;
        $settings->save();
    }
}
