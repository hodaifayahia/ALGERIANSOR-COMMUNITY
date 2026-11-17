<?php

namespace App\Console\Commands;

use App\Enums\AgreementStatus;
use App\Enums\AppReleaseStatus;
use App\Enums\TeamGroup;
use App\Enums\TestimonialStatus;
use App\Models\AppRelease;
use App\Models\FaqItem;
use App\Models\Institution;
use App\Models\MediaMention;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Settings\CompanyProfileSettings;
use App\Settings\GeneralSettings;
use App\Settings\PublicSiteSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\ManifestField;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\PublicSiteMode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * `asr:content-check` (contract §9.2b, owner decision 0.3.7): finds `[TO FILL` placeholders and missing required
 * facts that the public site would publish.
 *
 * Scans (a) the company profile, general and public site settings, the agreement through AgreementSource and the
 * primary institution's name, website and logo (`maps_to` targets); (b) the public pages' meta; (c) every section's
 * heading, intro, SEO summary and content; (d) published FAQ items, approved testimonials, published team members and
 * media mentions, site image alts and published release changelogs; (e) the lang files and vue-i18n catalogues.
 *
 * A finding is published when it sits in a visible section, a published record, a field shown by a visible section
 * type (CompanyProfileManifest::USAGE), the footer or the privacy page, or in (e); the agreement's signatories and
 * signing date are published only once it is signed or active (SIGNING_FIELDS). Statuses: `placeholder` and
 * `missing_required` (published → exit 1 with --fail or in production), `hidden` (not published) and `optional` (an
 * empty optional institution field, informational). Runs unrestricted (rule R1).
 */
#[Signature('asr:content-check
    {--json : Output the findings as JSON}
    {--fail : Exit with 1 when something published needs content (always on in production)}')]
#[Description('Report [TO FILL] placeholders and missing required content published on the public site')]
class ContentCheckCommand extends Command
{
    public const string PLACEHOLDER = 'placeholder';

    public const string MISSING_REQUIRED = 'missing_required';

    public const string HIDDEN = 'hidden';

    public const string OPTIONAL = 'optional';

    /**
     * Usage entries always published (layout and legal pages).
     *
     * @var list<string>
     */
    public const array ALWAYS_PUBLISHED = ['footer', 'legal_privacy'];

    /**
     * Agreement fields published only while the agreement is signed or active (AgreementPresenter, PartnershipPresenter
     * and the fact sheet drop them otherwise): before that, a placeholder in them is `hidden`, not blocking.
     *
     * @var list<string>
     */
    public const array SIGNING_FIELDS = ['agreement.signatories', 'agreement.signed_at'];

    public function handle(): int
    {
        $findings = self::audit();
        $blocking = array_values(array_filter($findings, fn (array $finding): bool => $finding['blocking']));

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'findings' => array_map(fn (array $finding): array => array_diff_key($finding, ['blocking' => true]), $findings),
                'blocking' => count($blocking),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } elseif ($findings === []) {
            $this->info(__('pages.content_check.clean'));
        } else {
            $this->table(
                [__('pages.content_check.columns.location'), __('pages.content_check.columns.field'), __('pages.content_check.columns.status')],
                array_map(fn (array $finding): array => [
                    $finding['location'],
                    $finding['field'],
                    __('pages.content_check.statuses.'.$finding['status']),
                ], $findings),
            );

            $this->line(__('pages.content_check.summary', ['blocking' => count($blocking), 'total' => count($findings)]));
        }

        $failing = $this->option('fail') || PublicSiteMode::isProduction();

        return $blocking !== [] && $failing ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Every finding, in a stable order (also counted by the dashboard's ContentToFillWidget).
     *
     * @return list<array{location: string, field: string, status: string, blocking: bool}>
     */
    public static function audit(): array
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): array {
            $audit = new self;

            $audit->settings();
            $audit->institution();
            $audit->otherSettings();
            $audit->pages();
            $audit->sections();
            $audit->records();
            $audit->catalogues();

            return $audit->findings();
        });
    }

    /**
     * @var array<string, array{location: string, field: string, status: string, blocking: bool}>
     */
    private array $findings = [];

    /**
     * Section type values shown on a visible section of some page.
     *
     * @var list<string>|null
     */
    private ?array $visibleTypes = null;

    /**
     * @return list<array{location: string, field: string, status: string, blocking: bool}>
     */
    protected function findings(): array
    {
        return array_values($this->findings);
    }

    /**
     * (a) Manifest fields stored in the company profile (the agreement through AgreementSource) and in GeneralSettings.
     */
    protected function settings(): void
    {
        $agreements = app(AgreementSource::class);
        $status = AgreementStatus::tryFrom((string) $agreements->rawValue('agreement.status'));
        $signed = $status?->requiresSigningDetails() ?? false;

        foreach (CompanyProfileManifest::fields() as $field) {
            $target = $field->target();

            if ($target === null || str_starts_with($target, 'institution.') || str_starts_with($target, 'team_members.')
                || in_array($target, ['section.press_photos', 'media_mentions'], true)) {
                continue;
            }

            $value = match (true) {
                str_starts_with($field->path, 'agreement.') => $agreements->rawValue($field->path),
                str_starts_with($target, 'general.social_links.') => data_get(GeneralSettings::valueOrDefault('social_links'), substr($target, 21)),
                str_starts_with($target, 'general.') => GeneralSettings::valueOrDefault(substr($target, 8)),
                default => CompanyProfileSettings::valueOrDefault($target),
            };

            if ($target === 'contact_map_latitude') {
                $longitude = CompanyProfileSettings::valueOrDefault('contact_map_longitude');
                $value = $value === null || $longitude === null ? null : [$value, $longitude];
            }

            $required = $field->required === true || ($field->required === 'when_signed' && $signed);
            $used = $this->isUsed($field->usage) && ($signed || ! in_array($field->path, self::SIGNING_FIELDS, true));

            $this->check($field->adminLocation, $this->label($field), $value, $used, $required);
        }
    }

    /**
     * (a) The primary institution: its name is required (hero, partnership, footer); a missing website or logo is
     * an optional row (the site shows the name as text).
     */
    protected function institution(): void
    {
        $institution = Institution::primary();
        $location = CompanyProfileManifest::adminLocation('institution.primary.name');

        $name = $institution->getTranslations('name');
        $this->check($location, 'university.name → institution.primary.name', $name, $this->isUsed(CompanyProfileManifest::usage('institution.primary.name')), required: true);

        foreach (['website' => $institution->website, 'logo' => $institution->logoUrl()] as $key => $value) {
            if (Placeholder::contains($value)) {
                $this->add($location, "university.{$key} → institution.primary.{$key}", self::PLACEHOLDER, true);
            } elseif ($value === null || $value === '') {
                $this->add($location, "university.{$key} → institution.primary.{$key}", self::OPTIONAL, false);
            }
        }
    }

    /**
     * (a) Other settings shown on every page (general and public site), scanned for placeholders. The general
     * properties holding manifest fields (contact details, tagline, social links) were checked by settings().
     */
    protected function otherSettings(): void
    {
        $checked = self::manifestGeneralProperties();

        foreach ([GeneralSettings::class => 'Settings → General settings', PublicSiteSettings::class => 'Settings → Public site settings'] as $class => $location) {
            $settings = $class::resolveSafely();

            foreach ($settings?->toArray() ?? [] as $property => $value) {
                $key = $class::group().'.'.$property;

                if (! in_array($key, $checked, true) && Placeholder::contains($value)) {
                    $this->add($location, $key, self::PLACEHOLDER, true);
                }
            }
        }
    }

    /**
     * The `general.<property>` keys targeted by manifest fields (`general.social_links.x` → `general.social_links`).
     *
     * @return list<string>
     */
    private static function manifestGeneralProperties(): array
    {
        $properties = [];

        foreach (CompanyProfileManifest::PROPERTY_MAP as $target) {
            if (str_starts_with($target, 'general.')) {
                $properties[] = implode('.', array_slice(explode('.', $target), 0, 2));
            }
        }

        return array_values(array_unique($properties));
    }

    /**
     * (b) Page meta (every page is public, indexable or not).
     */
    protected function pages(): void
    {
        foreach (PublicPage::query()->orderBy('id')->get() as $page) {
            foreach (['meta_title', 'meta_description'] as $attribute) {
                if (Placeholder::contains($page->getTranslations($attribute))) {
                    $this->add($this->pageLocation($page), $attribute, self::PLACEHOLDER, true);
                }
            }
        }
    }

    /**
     * (c) Every section's generic columns and content; published when the section is visible.
     */
    protected function sections(): void
    {
        $sections = PageSection::query()->with('page')->orderBy('public_page_id')->orderBy('sort_order')->orderBy('id')->get();

        foreach ($sections as $section) {
            $location = $this->pageLocation($section->page).' → '.$section->type->getLabel().' (#'.$section->anchor.')';
            $values = [
                'heading' => $section->getTranslations('heading'),
                'intro' => $section->getTranslations('intro'),
                'seo_summary' => $section->getTranslations('seo_summary'),
            ];

            foreach ((array) ($section->content ?? []) as $key => $value) {
                $values['content.'.$key] = $value;
            }

            foreach ($values as $field => $value) {
                if (Placeholder::contains($value)) {
                    $this->add($location, $field, $section->is_visible ? self::PLACEHOLDER : self::HIDDEN, $section->is_visible);
                }
            }
        }
    }

    /**
     * (d) Content records: published ones count, the others are informational.
     */
    protected function records(): void
    {
        $sets = [
            ['Website → FAQ', FaqItem::query()->orderBy('id')->get(), ['question', 'answer'], fn (Model $item): bool => (bool) $item->getAttribute('is_published')],
            ['Website → Testimonials', Testimonial::query()->orderBy('id')->get(), ['author_name', 'author_role', 'context', 'quote', 'video_url'], fn (Model $item): bool => $item->getAttribute('status') === TestimonialStatus::Approved],
            ['Website → Team', TeamMember::query()->orderBy('id')->get(), ['name_ar', 'name_latin', 'role', 'bio', 'linkedin_url'], fn (Model $item): bool => (bool) $item->getAttribute('is_published')],
            ['Website → Media mentions', MediaMention::query()->orderBy('id')->get(), ['outlet', 'title', 'url'], fn (Model $item): bool => (bool) $item->getAttribute('is_published')],
            ['Website → Site images', SiteImage::query()->orderBy('key')->get(), ['alt'], fn (Model $item): bool => true],
            ['Website → App releases', AppRelease::query()->orderBy('version_code')->get(), ['changelog'], fn (Model $item): bool => $item->getAttribute('status') === AppReleaseStatus::Published],
        ];

        foreach ($sets as [$location, $records, $attributes, $isPublished]) {
            foreach ($records as $record) {
                /** @var Model $record */
                $published = $isPublished($record);

                foreach ($attributes as $attribute) {
                    // attributesToArray() holds every translation of a translatable attribute (spatie/laravel-translatable).
                    $value = $record->attributesToArray()[$attribute] ?? null;

                    if (Placeholder::contains($value)) {
                        $this->add($location.' → '.$this->recordName($record), $attribute, $published ? self::PLACEHOLDER : self::HIDDEN, $published);
                    }
                }
            }
        }

        $this->teamMembers();
    }

    /**
     * (e) Interface strings: any placeholder in a lang file or a vue-i18n catalogue is published.
     */
    protected function catalogues(): void
    {
        $files = [
            ...File::glob(lang_path('*/*.php')),
            ...File::glob(resource_path('js/i18n/locales/*/*.json')),
        ];

        sort($files);

        foreach ($files as $file) {
            $contents = (string) file_get_contents($file);

            if (str_contains($contents, Placeholder::TOKEN)) {
                $this->add('Interface strings', str_replace(base_path().'/', '', $file), self::PLACEHOLDER, true);
            }
        }
    }

    /**
     * The team groups are required for production while a team section is visible: at least one published member each.
     */
    private function teamMembers(): void
    {
        $used = $this->isUsed(['team']);

        foreach (TeamGroup::cases() as $group) {
            $target = 'team_members.'.$group->value;
            $published = TeamMember::query()->where('group', $group->value)->where('is_published', true)->exists();

            if (! $published) {
                $this->add(CompanyProfileManifest::adminLocation($target), $target, $used ? self::MISSING_REQUIRED : self::HIDDEN, $used);
            }
        }
    }

    private function check(string $location, string $field, mixed $value, bool $used, bool $required): void
    {
        if (Placeholder::contains($value)) {
            $this->add($location, $field, $used ? self::PLACEHOLDER : self::HIDDEN, $used);

            return;
        }

        if ($required && self::isEmpty($value)) {
            $this->add($location, $field, $used ? self::MISSING_REQUIRED : self::HIDDEN, $used);
        }
    }

    private function add(string $location, string $field, string $status, bool $blocking): void
    {
        $this->findings[$location.'|'.$field] ??= [
            'location' => $location,
            'field' => $field,
            'status' => $status,
            'blocking' => $blocking,
        ];
    }

    /**
     * Whether a field's usage includes the footer, the privacy page or a section type that is visible on some page.
     *
     * @param  list<string>  $usage
     */
    private function isUsed(array $usage): bool
    {
        if (array_intersect($usage, self::ALWAYS_PUBLISHED) !== []) {
            return true;
        }

        $this->visibleTypes ??= PageSection::query()->where('is_visible', true)->distinct()->pluck('type')
            ->map(fn (mixed $type): string => $type instanceof \BackedEnum ? (string) $type->value : (string) $type)
            ->all();

        return array_intersect($usage, $this->visibleTypes) !== [];
    }

    private function label(ManifestField $field): string
    {
        $target = $field->target();

        return $field->mapsTo !== null && $target !== null && $target !== $field->property
            ? "{$field->path} → {$target}"
            : $field->path;
    }

    private function pageLocation(?PublicPage $page): string
    {
        return 'Website → Public pages → '.($page !== null ? $page->key->getLabel() : '—');
    }

    private function recordName(Model $record): string
    {
        try {
            return (string) ($record->getAttribute('uuid') ?? $record->getKey());
        } catch (Throwable) {
            return (string) $record->getKey();
        }
    }

    public static function isEmpty(mixed $value): bool
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return true;
        }

        if (LocalizedValue::isTranslations($value)) {
            return array_filter($value, fn (mixed $text): bool => is_string($text) && trim($text) !== '') === [];
        }

        return $value === [];
    }
}
