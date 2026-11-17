<?php

namespace App\Settings;

/**
 * Community moderation settings (group `community`, Phase 4 contract §3, ADR P4-G/P4-H), edited by national
 * administrators on ManageCommunitySettings: the Arabic and French banned-word lists (whole words or phrases; a
 * post or comment containing one is refused, never masked) and the number of open reports that hides a post or a
 * comment automatically until a moderator reviews it.
 *
 * The default lists hold only unambiguous insults and slurs, never a word with a common neutral meaning.
 */
class CommunitySettings extends AsrSettings
{
    /** @var list<string> */
    public array $banned_words_ar;

    /** @var list<string> */
    public array $banned_words_fr;

    public int $auto_hide_threshold;

    public static function group(): string
    {
        return 'community';
    }

    /**
     * @return array{banned_words_ar: list<string>, banned_words_fr: list<string>, auto_hide_threshold: int}
     */
    public static function defaults(): array
    {
        return [
            'banned_words_ar' => [
                'عاهرة',
                'عاهر',
                'قحبة',
                'شرموطة',
                'شرموط',
                'منيوك',
                'منيوكة',
                'زامل',
                'لوطي',
                'ديوث',
                'قواد',
                'ابن الكلب',
                'ابن الحرام',
                'يا حيوان',
            ],
            'banned_words_fr' => [
                'connard',
                'connasse',
                'salope',
                'salaud',
                'enculé',
                'pétasse',
                'pute',
                'enfoiré',
                'nique ta mère',
                'ntm',
                'bougnoule',
                'youpin',
                'sale arabe',
                'sale juif',
            ],
            'auto_hide_threshold' => 3,
        ];
    }

    /**
     * Both lists, Arabic first (the filter always checks both, whatever the member's language).
     *
     * @return list<string>
     */
    public static function bannedWords(): array
    {
        $words = [];

        foreach (['banned_words_ar', 'banned_words_fr'] as $property) {
            $list = static::valueOrDefault($property);

            foreach (is_array($list) ? $list : [] as $word) {
                if (is_string($word) && trim($word) !== '') {
                    $words[] = trim($word);
                }
            }
        }

        return $words;
    }

    /**
     * Open reports that hide a visible post or comment automatically (at least 1).
     */
    public static function autoHideThreshold(): int
    {
        return max(1, (int) static::valueOrDefault('auto_hide_threshold'));
    }
}
