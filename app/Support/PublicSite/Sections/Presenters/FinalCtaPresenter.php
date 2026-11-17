<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\AppRelease;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * The closing invitation (contract §3.2 `final_cta`), on every page: a text, the main button (`join` →
 * `primary_href`, `/register` by default) and either the page's secondary link (audience pages) or the app and
 * contact buttons (home). The app button says "coming soon" until an APK release is published.
 */
final class FinalCtaPresenter implements SectionPresenter
{
    /**
     * Null when neither a text nor a button label survives the placeholder rule.
     *
     * @return SectionPayload|null `data`: array{text: string|null, text_lang?: string, join: string|null, primary_href: string|null, secondary_label: string|null, secondary_href: string|null, download: string|null, app_href: string|null, app_status: 'available'|'prerelease', contact: string|null, contact_href: string|null}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $isAvailable = AppRelease::current() !== null;
        $text = $context->localized($section->contentValue('text'));
        $join = $context->text($section->contentValue('join'));
        $primaryHref = $context->href($this->string($section->contentValue('primary_href')) ?? '/register');
        $secondaryLabel = $context->text($section->contentValue('secondary_label'));
        $secondaryHref = $context->href($this->string($section->contentValue('secondary_href')));
        $download = $context->text($section->contentValue($isAvailable ? 'download' : 'download_prerelease'));
        $contact = $context->text($section->contentValue('contact'));

        $data = [
            'text' => $text['text'] ?? null,
            'join' => $join,
            'primary_href' => $join !== null ? $primaryHref : null,
            'secondary_label' => $secondaryHref !== null ? $secondaryLabel : null,
            'secondary_href' => $secondaryLabel !== null ? $secondaryHref : null,
            'download' => $download,
            'app_href' => $download !== null ? $context->href('/app') : null,
            'app_status' => $isAvailable ? 'available' : 'prerelease',
            'contact' => $contact,
            'contact_href' => $contact !== null ? $context->href('/contact') : null,
        ];

        if (($text['lang'] ?? null) !== null) {
            $data['text_lang'] = $text['lang'];
        }

        if ($data['text'] === null && $join === null && $data['secondary_label'] === null) {
            return null;
        }

        return SectionPayload::static($data);
    }

    private function string(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
