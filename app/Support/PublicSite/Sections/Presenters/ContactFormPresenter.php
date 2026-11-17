<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\ContactCategory;
use App\Http\Requests\PublicSite\StoreContactMessageRequest;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `contact_form` (Phase 3 contract §3.2, §8.1): the topics offered (option `categories`, every topic when empty) and the
 * message length limits of StoreContactMessageRequest. Field labels and the consent text are UI strings of the `engage`
 * namespace; the heading and introduction are the section's own columns.
 */
final class ContactFormPresenter implements SectionPresenter
{
    /**
     * A static payload `{categories: list<string>, message_min: int, message_max: int}` (ContactCategory values, in
     * declaration order).
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        return SectionPayload::static([
            'categories' => self::categories($section->option('categories')),
            'message_min' => StoreContactMessageRequest::MESSAGE_MIN_LENGTH,
            'message_max' => StoreContactMessageRequest::MESSAGE_MAX_LENGTH,
        ]);
    }

    /**
     * The chosen topics that exist, in declaration order; every topic when none is chosen.
     *
     * @return list<string>
     */
    public static function categories(mixed $chosen): array
    {
        $chosen = is_array($chosen) ? array_filter($chosen, is_string(...)) : [];
        $categories = array_values(array_filter(
            ContactCategory::values(),
            fn (string $value): bool => in_array($value, $chosen, true),
        ));

        return $categories === [] ? ContactCategory::values() : $categories;
    }
}
