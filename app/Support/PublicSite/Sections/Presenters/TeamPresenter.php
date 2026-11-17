<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\Locale;
use App\Enums\TeamGroup;
use App\Models\PageSection;
use App\Models\TeamMember;
use App\Support\PublicSite\ImageSource;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * The team section (contract §3.2): published team members of the groups chosen in `options.groups`, grouped in the
 * TeamGroup order. A photo is shown only once photo consent is recorded (and only its re-encoded public conversions);
 * otherwise the card shows initials. Names stay in their own script: on an Arabic page the Arabic name leads, on a
 * French or English page the Latin spelling leads and the Arabic name follows with `lang="ar"`. No showcase dataset.
 */
final class TeamPresenter implements SectionPresenter
{
    /**
     * Hosts accepted for a member's LinkedIn link (the admin form validates the same list).
     *
     * @var list<string>
     */
    public const array LINKEDIN_HOSTS = ['linkedin.com', 'www.linkedin.com'];

    /**
     * @return SectionPayload `data`: array{groups: list<array{group: string, items: list<array{
     *                        id: string, name: string, name_lang: string|null, other_name: string|null, other_name_lang: string|null,
     *                        role: string|null, role_lang: string|null, bio: string|null, bio_lang: string|null,
     *                        photo: array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}|null,
     *                        initials: string, linkedin_url: string|null
     *                        }>}>}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $groups = $this->groups($section->option('groups'));

        $members = TeamMember::query()
            ->published()
            ->whereIn('group', array_map(static fn (TeamGroup $group): string => $group->value, $groups))
            ->ordered()
            ->with('media')
            ->get();

        $grouped = [];

        foreach ($members as $member) {
            $item = $this->member($member, $context);

            if ($item === null) {
                continue;
            }

            $grouped[$member->group->value] ??= ['group' => $member->group->value, 'items' => []];
            $grouped[$member->group->value]['items'][] = $item;
        }

        $data = ['groups' => array_values($grouped)];

        return $data['groups'] === [] ? SectionPayload::empty($data) : SectionPayload::live($data);
    }

    /**
     * @return list<TeamGroup>
     */
    private function groups(mixed $option): array
    {
        if (! is_array($option) || $option === []) {
            return TeamGroup::cases();
        }

        $groups = [];

        foreach ($option as $value) {
            $group = is_string($value) ? TeamGroup::tryFrom($value) : null;

            if ($group !== null) {
                $groups[] = $group;
            }
        }

        return $groups === [] ? TeamGroup::cases() : $groups;
    }

    /**
     * One card, or null when the member has no name left once placeholders are stripped.
     *
     * @return array<string, mixed>|null
     */
    private function member(TeamMember $member, SectionContext $context): ?array
    {
        $arabic = $context->text($member->name_ar);
        $latin = $context->text($member->name_latin);
        $arabicFirst = $context->locale === Locale::Ar;

        $name = $arabicFirst ? ($arabic ?? $latin) : ($latin ?? $arabic);

        if ($name === null) {
            return null;
        }

        $nameIsArabic = $name === $arabic;
        $other = $nameIsArabic ? $latin : $arabic;
        $role = $context->localized($member->getTranslations('role'));
        $bio = $context->localized($member->getTranslations('bio'));

        return [
            'id' => $member->uuid,
            'name' => $name,
            'name_lang' => $this->scriptLang($nameIsArabic, $context),
            'other_name' => $other,
            'other_name_lang' => $other === null ? null : $this->scriptLang(! $nameIsArabic, $context),
            'role' => $role['text'] ?? null,
            'role_lang' => $role['lang'] ?? null,
            'bio' => $bio['text'] ?? null,
            'bio_lang' => $bio['lang'] ?? null,
            'photo' => $this->photo($member),
            'initials' => self::initials($name),
            'linkedin_url' => $this->linkedin($member->linkedin_url, $context),
        ];
    }

    /**
     * The `lang` of a name written in Arabic or Latin script, or null when it is the page's language. Latin spellings
     * of Algerian names follow the civil-record (French) conventions.
     */
    private function scriptLang(bool $arabicScript, SectionContext $context): ?string
    {
        if ($arabicScript) {
            return $context->locale === Locale::Ar ? null : Locale::Ar->value;
        }

        return $context->locale === Locale::Ar ? Locale::Fr->value : null;
    }

    /**
     * @return array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}|null
     */
    private function photo(TeamMember $member): ?array
    {
        if (! $member->canShowPhoto()) {
            return null;
        }

        $media = $member->getFirstMedia(TeamMember::PHOTO_COLLECTION);

        if ($media === null) {
            return null;
        }

        $image = ImageSource::fromMedia($media, '');

        return $image->src === null ? null : $image->toArray();
    }

    private function linkedin(?string $url, SectionContext $context): ?string
    {
        $safe = $context->href($url);

        if ($safe === null) {
            return null;
        }

        $host = strtolower((string) parse_url($safe, PHP_URL_HOST));

        return in_array($host, self::LINKEDIN_HOSTS, true) ? $safe : null;
    }

    /**
     * Up to two initials of a name (first letters of its first two words), for the avatar without a photo.
     */
    public static function initials(string $name): string
    {
        $words = preg_split('/[\s\-]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials;
    }
}
