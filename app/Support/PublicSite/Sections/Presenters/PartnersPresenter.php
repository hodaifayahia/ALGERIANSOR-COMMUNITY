<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\Locale;
use App\Enums\PartnerTier;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Enums\ShowcaseDataset;
use App\Models\Organization;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\Showcase\ShowcaseRepository;

/**
 * Partners and agreements (contract §3.2): the Phase 2 organisations shown publicly (`Organization::public()->ordered()`:
 * active and `is_public`), grouped by display tier in PartnerTier::order() (organisations without a tier last, in an
 * untitled group), limited to the tiers ticked in `options.tiers`. A logo is the organisation's re-encoded `card`
 * conversion; without one the tile shows a monogram on a brand colour. Without any public organisation, the fictional
 * showcase datasets partners.json and agreements.json in the showcase environments only (their tiers mapped here,
 * never by `tryFrom` on raw JSON), else an empty payload whose state invites organisations to become partners.
 *
 * Signed agreements have no live source before the agreements registry (Phase 9): live payloads carry none.
 */
final class PartnersPresenter implements SectionPresenter
{
    /**
     * Monogram backgrounds: 600–800 brand shades, so white letters keep at least 3:1 contrast (large text).
     *
     * @var list<string>
     */
    public const array MONOGRAM_COLORS = [
        '#0E7C86', '#1F6F4A', '#AB710E', '#03666F', '#8C5A01', '#2D875C', '#3A4553', '#025158', '#6D4500', '#47433D',
    ];

    /**
     * Side of the organisation logo's `card` conversion (Phase 2: Fit::Contain 480×480).
     */
    private const int LOGO_SIZE = 480;

    /**
     * @return SectionPayload `data`: array{
     *                        groups: list<array{tier: string|null, items: list<array{id: string, name: string, name_lang: string|null, logo: array<string, mixed>|null, monogram: string, color: string, url: string|null}>}>,
     *                        agreements: list<array{id: string, title: string, title_lang: string|null, partner: string|null, partner_lang: string|null, signed_on: string|null, expires_on: string|null}>,
     *                        become_partner_href: string|null
     *                        }
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $tiers = $this->tiers($section->option('tiers'));
        $becomePartner = (bool) $section->option('show_become_partner', true) ? $this->becomePartnerHref($section, $context) : null;
        $showAgreements = (bool) $section->option('show_agreements', true);

        $groups = $this->live($context, $tiers);

        if ($groups !== []) {
            return SectionPayload::live(['groups' => $groups, 'agreements' => [], 'become_partner_href' => $becomePartner]);
        }

        $groups = $this->showcase($context, $tiers);

        if ($groups !== []) {
            return SectionPayload::showcase([
                'groups' => $groups,
                'agreements' => $showAgreements ? $this->showcaseAgreements($context) : [],
                'become_partner_href' => $becomePartner,
            ]);
        }

        return SectionPayload::empty(['groups' => [], 'agreements' => [], 'become_partner_href' => $becomePartner]);
    }

    /**
     * Maps a showcase partner (partners.json, ShowcaseRepository::ENUM_FIELDS) to a display tier: `strategic` →
     * Strategic; a media organisation → Media; `partner`, `supporter` and anything else → Supporting.
     *
     * @param  array<string, mixed>  $item
     */
    public static function tierFromShowcase(array $item): PartnerTier
    {
        if (($item['type'] ?? null) === 'media') {
            return PartnerTier::Media;
        }

        return match ($item['tier'] ?? null) {
            'strategic' => PartnerTier::Strategic,
            default => PartnerTier::Supporting,
        };
    }

    /**
     * A stable monogram colour for an organisation without its own badge colour.
     */
    public static function monogramColor(string $seed): string
    {
        return self::MONOGRAM_COLORS[crc32($seed) % count(self::MONOGRAM_COLORS)];
    }

    /**
     * @return list<PartnerTier>
     */
    private function tiers(mixed $option): array
    {
        if (! is_array($option) || $option === []) {
            return PartnerTier::cases();
        }

        $tiers = [];

        foreach ($option as $value) {
            $tier = is_string($value) ? PartnerTier::tryFrom($value) : null;

            if ($tier !== null) {
                $tiers[] = $tier;
            }
        }

        return $tiers === [] ? PartnerTier::cases() : $tiers;
    }

    /**
     * @param  list<PartnerTier>  $tiers
     * @return list<array{tier: string|null, items: list<array<string, mixed>>}>
     */
    private function live(SectionContext $context, array $tiers): array
    {
        $organizations = Organization::query()->public()->ordered()->with('media')->get();
        $grouped = [];

        foreach ($organizations as $organization) {
            $tier = $organization->tier;

            if ($tier !== null && ! in_array($tier, $tiers, true)) {
                continue;
            }

            $name = $context->localized($organization->getTranslations('name'));

            if ($name === null) {
                continue;
            }

            $logoUrl = $organization->logoUrl('card');
            $website = $context->href($organization->website);

            $grouped[$tier === null ? '' : $tier->value][] = [
                'id' => (string) $organization->slug,
                'name' => $name['text'],
                'name_lang' => $name['lang'],
                'logo' => $logoUrl === null ? null : [
                    'src' => $logoUrl,
                    'webp_srcset' => null,
                    'avif_srcset' => null,
                    'width' => self::LOGO_SIZE,
                    'height' => self::LOGO_SIZE,
                    'alt' => '',
                ],
                'monogram' => $this->monogram($organization->getTranslations('short_name'), $organization->getTranslations('name')),
                'color' => self::monogramColor((string) $organization->slug),
                'url' => $website !== null && str_starts_with($website, 'http') ? $website : null,
            ];
        }

        return $this->ordered($grouped);
    }

    /**
     * @param  list<PartnerTier>  $tiers
     * @return list<array{tier: string|null, items: list<array<string, mixed>>}>
     */
    private function showcase(SectionContext $context, array $tiers): array
    {
        $grouped = [];

        foreach ($context->showcase()->items(ShowcaseDataset::Partners) as $item) {
            $tier = self::tierFromShowcase($item);

            if (! in_array($tier, $tiers, true)) {
                continue;
            }

            $name = $context->localized($item['name'] ?? null);

            if ($name === null) {
                continue;
            }

            $slug = is_string($item['slug'] ?? null) ? $item['slug'] : $name['text'];
            $color = is_string($item['color'] ?? null) && preg_match('/^#[0-9A-Fa-f]{6}$/', $item['color']) === 1
                ? strtoupper($item['color'])
                : self::monogramColor($slug);

            $grouped[$tier->value][] = [
                'id' => 'showcase-'.$slug,
                'name' => $name['text'],
                'name_lang' => $name['lang'],
                'logo' => null,
                'monogram' => is_string($item['monogram'] ?? null) && $item['monogram'] !== ''
                    ? mb_substr($item['monogram'], 0, 2)
                    : $this->monogram($item['short_name'] ?? null, $item['name'] ?? null),
                'color' => $color,
                'url' => null,
            ];
        }

        return $this->ordered($grouped);
    }

    /**
     * Groups in PartnerTier::order(), organisations without a tier (key '') last.
     *
     * @param  array<string, list<array<string, mixed>>>  $grouped
     * @return list<array{tier: string|null, items: list<array<string, mixed>>}>
     */
    private function ordered(array $grouped): array
    {
        $groups = [];
        $cases = PartnerTier::cases();

        usort($cases, static fn (PartnerTier $a, PartnerTier $b): int => $a->order() <=> $b->order());

        foreach ($cases as $tier) {
            if (isset($grouped[$tier->value])) {
                $groups[] = ['tier' => $tier->value, 'items' => $grouped[$tier->value]];
            }
        }

        if (isset($grouped[''])) {
            $groups[] = ['tier' => null, 'items' => $grouped['']];
        }

        return $groups;
    }

    /**
     * Two initials (from the short name, else the name; French, English, then Arabic), skipping short lower-case
     * words such as articles ("Association des palmiers verts" → "AP").
     */
    private function monogram(mixed $shortName, mixed $name): string
    {
        foreach ([$shortName, $name] as $translations) {
            if (! is_array($translations)) {
                continue;
            }

            foreach ([Locale::Fr->value, Locale::En->value, Locale::Ar->value] as $locale) {
                $text = $translations[$locale] ?? null;

                if (is_string($text) && trim($text) !== '') {
                    $words = array_values(array_filter(
                        preg_split('/[\s\-’\']+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [],
                        static fn (string $word): bool => mb_strlen($word) > 3 || preg_match('/^\p{Lu}/u', $word) === 1,
                    ));

                    return TeamPresenter::initials(implode(' ', $words === [] ? [trim($text)] : $words));
                }
            }
        }

        return '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function showcaseAgreements(SectionContext $context): array
    {
        $agreements = [];

        foreach ($context->showcase()->items(ShowcaseDataset::Agreements) as $item) {
            $title = $context->localized($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $partner = is_string($item['partner'] ?? null) ? $context->showcase()->find(ShowcaseDataset::Partners, $item['partner']) : null;
            $partnerName = $partner === null ? null : $context->localized($partner['name'] ?? null);
            $signed = is_numeric($item['signed_days_ago'] ?? null) ? ShowcaseRepository::dateFromOffset(-(int) $item['signed_days_ago']) : null;
            $years = is_numeric($item['duration_years'] ?? null) ? (int) $item['duration_years'] : null;

            $agreements[] = [
                'id' => 'showcase-'.(is_string($item['slug'] ?? null) ? $item['slug'] : (string) count($agreements)),
                'title' => $title['text'],
                'title_lang' => $title['lang'],
                'partner' => $partnerName['text'] ?? null,
                'partner_lang' => $partnerName['lang'] ?? null,
                'signed_on' => $signed?->toDateString(),
                'expires_on' => $signed !== null && $years !== null ? $signed->addYears($years)->toDateString() : null,
            ];
        }

        return $agreements;
    }

    /**
     * The partnership form of the page when it is visible there (`#apply` on /for-partners), else the Phase 2 form page.
     */
    private function becomePartnerHref(PageSection $section, SectionContext $context): ?string
    {
        if ($context->page === PublicPageKey::ForPartners && $section->public_page_id !== null) {
            $anchor = PageSection::query()
                ->where('public_page_id', $section->public_page_id)
                ->where('type', SectionType::PartnerApplicationForm->value)
                ->where('is_visible', true)
                ->value('anchor');

            if (is_string($anchor) && $anchor !== '') {
                return '#'.$anchor;
            }
        }

        return $context->href(route('partners.apply.create', absolute: false));
    }
}
