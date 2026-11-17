<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\Locale;
use App\Enums\ShowcaseDataset;
use App\Enums\TestimonialAudience;
use App\Models\PageSection;
use App\Models\Testimonial;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\ImageSource;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * Testimonials (contract §3.2, Law 18-07): approved testimonials with recorded consent of the audiences chosen in
 * `options.audiences` (null or empty = every audience), featured first, at most `options.limit`; then items of the
 * FeaturedContent slot `testimonials.reflections` (teacher reflections, Phase 4). Without any, the fictional showcase
 * dataset testimonials.json in the showcase environments only, else an empty payload.
 *
 * A photo is published only with photo consent (re-encoded conversions only); a video only with video consent and a
 * YouTube address (rendered through the click-to-load VideoFacade). Never depends on the signed-in user.
 */
final class TestimonialsPresenter implements SectionPresenter
{
    public const int DEFAULT_LIMIT = 6;

    public const int MAX_LIMIT = 12;

    /**
     * @return SectionPayload `data`: array{items: list<array{
     *                        id: string, audience: string, quote: string, quote_lang: string|null, name: string, name_lang: string|null,
     *                        role: string|null, role_lang: string|null, context: string|null, context_lang: string|null,
     *                        organization: string|null, organization_lang: string|null, initials: string, video_url: string|null,
     *                        photo: array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}|null
     *                        }>, show_consent_note: bool}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $audiences = $this->audiences($section->option('audiences'));
        $limit = $this->limit($section->option('limit'));
        $showConsentNote = (bool) $section->option('show_consent_note', true);

        $items = $this->live($context, $audiences, $limit);

        if (count($items) < $limit) {
            foreach ($context->featured()->items(FeaturedContent::REFLECTIONS, $context->locale->value, $limit - count($items)) as $reflection) {
                $items[] = $reflection;
            }
        }

        if ($items !== []) {
            return SectionPayload::live(['items' => array_slice($items, 0, $limit), 'show_consent_note' => $showConsentNote]);
        }

        $items = $this->showcase($context, $audiences, $limit);

        if ($items !== []) {
            return SectionPayload::showcase(['items' => $items, 'show_consent_note' => $showConsentNote]);
        }

        return SectionPayload::empty(['items' => [], 'show_consent_note' => $showConsentNote]);
    }

    /**
     * Maps a `role` of the showcase dataset (ShowcaseRepository::ENUM_FIELDS) to an audience.
     */
    public static function audienceFromShowcase(string $role): ?TestimonialAudience
    {
        return match ($role) {
            'student' => TestimonialAudience::Student,
            'teacher' => TestimonialAudience::Teacher,
            'partner' => TestimonialAudience::Partner,
            'alumni' => TestimonialAudience::Alumni,
            default => null,
        };
    }

    /**
     * @return list<TestimonialAudience>|null null = every audience
     */
    private function audiences(mixed $option): ?array
    {
        if (! is_array($option) || $option === []) {
            return null;
        }

        $audiences = [];

        foreach ($option as $value) {
            $audience = is_string($value) ? TestimonialAudience::tryFrom($value) : null;

            if ($audience !== null) {
                $audiences[] = $audience;
            }
        }

        return $audiences === [] ? null : $audiences;
    }

    private function limit(mixed $option): int
    {
        $limit = is_numeric($option) ? (int) $option : self::DEFAULT_LIMIT;

        return max(1, min(self::MAX_LIMIT, $limit));
    }

    /**
     * @param  list<TestimonialAudience>|null  $audiences
     * @return list<array<string, mixed>>
     */
    private function live(SectionContext $context, ?array $audiences, int $limit): array
    {
        $testimonials = Testimonial::query()
            ->approved()
            ->forAudience($audiences)
            ->with(['media', 'organization'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $items = [];

        foreach ($testimonials as $testimonial) {
            $quote = $context->localized($testimonial->getTranslations('quote'));
            $name = $context->localized($testimonial->getTranslations('author_name'));

            if ($quote === null || $name === null) {
                continue;
            }

            $role = $context->localized($testimonial->getTranslations('author_role'));
            $line = $context->localized($testimonial->getTranslations('context'));
            $organization = $testimonial->organization === null
                ? null
                : $context->localized($testimonial->organization->getTranslations('name'));

            $items[] = [
                'id' => $testimonial->uuid,
                'audience' => $testimonial->audience->value,
                'quote' => $quote['text'],
                'quote_lang' => $quote['lang'],
                'name' => $name['text'],
                'name_lang' => $name['lang'],
                'role' => $role['text'] ?? null,
                'role_lang' => $role['lang'] ?? null,
                'context' => $line['text'] ?? null,
                'context_lang' => $line['lang'] ?? null,
                'organization' => $organization['text'] ?? null,
                'organization_lang' => $organization['lang'] ?? null,
                'initials' => TeamPresenter::initials($name['text']),
                'video_url' => $this->video($testimonial),
                'photo' => $this->photo($testimonial),
            ];
        }

        return $items;
    }

    private function video(Testimonial $testimonial): ?string
    {
        if (! $testimonial->consent_video || ! $testimonial->hasConsent()) {
            return null;
        }

        $id = SafeUrl::youtubeId($testimonial->video_url);

        return $id === null ? null : 'https://www.youtube.com/watch?v='.$id;
    }

    /**
     * @return array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}|null
     */
    private function photo(Testimonial $testimonial): ?array
    {
        if (! $testimonial->canShowPhoto()) {
            return null;
        }

        $media = $testimonial->getFirstMedia(Testimonial::PHOTO_COLLECTION);

        if ($media === null) {
            return null;
        }

        $image = ImageSource::fromMedia($media, '');

        return $image->src === null ? null : $image->toArray();
    }

    /**
     * Demo testimonials (no photo, no video: the initials avatar is shown). Arabic pages show the Arabic name, French
     * and English pages the civil-record Latin spelling.
     *
     * @param  list<TestimonialAudience>|null  $audiences
     * @return list<array<string, mixed>>
     */
    private function showcase(SectionContext $context, ?array $audiences, int $limit): array
    {
        $items = [];

        foreach ($context->showcase()->items(ShowcaseDataset::Testimonials) as $item) {
            $audience = self::audienceFromShowcase(is_string($item['role'] ?? null) ? $item['role'] : '');

            if ($audience === null || ($audiences !== null && ! in_array($audience, $audiences, true))) {
                continue;
            }

            $quote = $context->localized($item['quote'] ?? null);
            $name = $this->showcaseName($item['author'] ?? null, $context);

            if ($quote === null || $name === null) {
                continue;
            }

            $line = $context->localized($item['context'] ?? null);
            $organization = $this->showcaseOrganization($item['organization'] ?? null, $context);

            $items[] = [
                'id' => 'showcase-'.(is_string($item['slug'] ?? null) ? $item['slug'] : (string) count($items)),
                'audience' => $audience->value,
                'quote' => $quote['text'],
                'quote_lang' => $quote['lang'],
                'name' => $name['text'],
                'name_lang' => $name['lang'],
                'role' => null,
                'role_lang' => null,
                'context' => $line['text'] ?? null,
                'context_lang' => $line['lang'] ?? null,
                'organization' => $organization['text'] ?? null,
                'organization_lang' => $organization['lang'] ?? null,
                'initials' => TeamPresenter::initials($name['text']),
                'video_url' => null,
                'photo' => null,
            ];

            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * @return array{text: string, lang: string|null}|null
     */
    private function showcaseName(mixed $author, SectionContext $context): ?array
    {
        if (! is_array($author)) {
            return null;
        }

        $arabic = is_string($author['ar'] ?? null) ? $author['ar'] : null;
        $latin = is_string($author['latin'] ?? null) ? $author['latin'] : null;

        if ($context->locale === Locale::Ar) {
            return $arabic !== null ? ['text' => $arabic, 'lang' => null] : ($latin !== null ? ['text' => $latin, 'lang' => Locale::Fr->value] : null);
        }

        return $latin !== null ? ['text' => $latin, 'lang' => null] : ($arabic !== null ? ['text' => $arabic, 'lang' => Locale::Ar->value] : null);
    }

    /**
     * The demo partner organisation's name (partners.json slug), or null.
     *
     * @return array{text: string, lang: string|null}|null
     */
    private function showcaseOrganization(mixed $slug, SectionContext $context): ?array
    {
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        $organization = $context->showcase()->find(ShowcaseDataset::Partners, $slug);

        return $organization === null ? null : $context->localized($organization['name'] ?? null);
    }
}
