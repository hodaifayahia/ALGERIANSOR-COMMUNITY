<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * The values block (contract §3.2 `values_block`): Qur'an 5:2 and the hadith of the believers as a building, from the
 * owner-approved, source-checked file database/data/values.json. The Arabic text is always shown (with `lang="ar"`);
 * French and English pages add the translation recorded in the file (it names its translator).
 */
final class ValuesBlockPresenter implements SectionPresenter
{
    public const string FILE = 'data/values.json';

    /**
     * @return SectionPayload|null `data`: array{quotes: list<array{key: 'verse'|'hadith', text: string, translation: string|null}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $values = self::load();
        $locale = $context->locale->value;
        $quotes = [];

        foreach (['verse', 'hadith'] as $key) {
            $entry = is_array($values[$key] ?? null) ? $values[$key] : [];
            $arabic = is_string($entry['ar'] ?? null) ? trim($entry['ar']) : '';

            if ($arabic === '') {
                continue;
            }

            $translation = $locale !== 'ar' && is_string($entry[$locale] ?? null) && trim($entry[$locale]) !== ''
                ? trim($entry[$locale])
                : null;

            $quotes[] = ['key' => $key, 'text' => $arabic, 'translation' => $translation];
        }

        return $quotes === [] ? null : SectionPayload::static(['quotes' => $quotes]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function load(): array
    {
        $path = database_path(self::FILE);

        if (! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }
}
