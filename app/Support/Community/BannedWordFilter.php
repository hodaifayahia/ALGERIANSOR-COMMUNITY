<?php

namespace App\Support\Community;

use App\Settings\CommunitySettings;
use Normalizer;

/**
 * Arabic and French banned-word filter (Phase 4 contract §7, ADR P4-G). Text containing a banned word or phrase is
 * refused, never masked, and the error never names the word. Both lists always apply.
 *
 * Matching is done on normalised text: lowercase, accents/harakat/hamza marks removed (NFD then `\p{Mn}`), tatweel
 * removed, ى→ي, ة→ه, letters repeated 3 times or more collapsed. Each entry matches as a whole word or phrase, with
 * optional Arabic proclitics (و ف ب ل ك, then ال) — never as a substring of another word.
 */
final class BannedWordFilter
{
    public function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);
        $text = is_string($decomposed) ? $decomposed : $text;

        $text = preg_replace('/\p{Mn}+/u', '', $text) ?? $text;
        $text = str_replace(["\u{0640}", 'ى', 'ة', '’', 'ʼ'], ['', 'ي', 'ه', "'", "'"], $text);
        $text = preg_replace('/(\p{L})\1{2,}/u', '$1', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    public function containsBannedWord(string $plain): bool
    {
        if (trim($plain) === '') {
            return false;
        }

        $text = $this->normalize($plain);

        foreach (CommunitySettings::bannedWords() as $entry) {
            $normalised = $this->normalize($entry);

            if ($normalised === '') {
                continue;
            }

            $phrase = implode('\s+', array_map(
                static fn (string $word): string => preg_quote($word, '/'),
                preg_split('/\s+/u', $normalised, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            ));

            if (preg_match('/(?<!\p{L})(?:[وفبلك])?(?:ال)?'.$phrase.'(?!\p{L})/u', $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
