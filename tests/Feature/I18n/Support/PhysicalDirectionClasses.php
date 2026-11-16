<?php

namespace Tests\Feature\I18n\Support;

/**
 * Finds physical-direction styling (ml-4, text-left, border-r, margin-left: …) in template source.
 *
 * The interface is RTL-first (golden rule 4): Arabic is the default locale, so spacing, alignment,
 * borders and corners must use logical utilities (ms-/me-/ps-/pe-/start-/end-/text-start/…) that
 * flip automatically with the document direction.
 *
 * Classes scoped with the rtl: or ltr: variant are accepted: they are explicitly direction-aware.
 */
final class PhysicalDirectionClasses
{
    /**
     * Characters that separate class candidates in Vue, Blade, TypeScript and PHP source.
     */
    private const TOKEN = '/[^\s"\'`{},;]+/u';

    /**
     * Tailwind values accepted after a spacing or inset prefix: numbers, fractions, keywords,
     * arbitrary values ([…]) and CSS variable shorthands ((--name)).
     */
    private const VALUE = '(?:\d+(?:\.\d+)?|\d+\/\d+|px|auto|full|\[[^\]]+\]|\([^)]+\))';

    /**
     * Physical utilities; capture group 1 is the physical prefix.
     *
     * @var list<string>
     */
    private const UTILITIES = [
        '/^((?:scroll-)?[mp][lr])-'.self::VALUE.'$/',
        '/^(left|right)-'.self::VALUE.'$/',
        '/^((?:text|float|clear)-(?:left|right))$/',
        '/^(rounded-[tb]?[lr])(?:-[^\s:]+)?$/',
        '/^(border-[lr])(?:-[^\s:]+)?$/',
    ];

    /**
     * Physical CSS declarations in inline styles and <style> blocks; capture group 1 is the property.
     *
     * @var list<string>
     */
    private const DECLARATIONS = [
        '/(?<![\w-])((?:margin|padding|border)-(?:left|right)(?:-(?:width|style|color))?)\s*:/i',
        '/(?<![\w-])((?:text-align|float|clear)\s*:\s*(?:left|right))(?![\w-])/i',
    ];

    /**
     * Logical replacements of the physical prefixes.
     *
     * @var array<string, string>
     */
    private const LOGICAL = [
        'ml' => 'ms', 'mr' => 'me', 'pl' => 'ps', 'pr' => 'pe',
        'scroll-ml' => 'scroll-ms', 'scroll-mr' => 'scroll-me', 'scroll-pl' => 'scroll-ps', 'scroll-pr' => 'scroll-pe',
        'left' => 'start', 'right' => 'end',
        'text-left' => 'text-start', 'text-right' => 'text-end',
        'float-left' => 'float-start', 'float-right' => 'float-end',
        'clear-left' => 'clear-start', 'clear-right' => 'clear-end',
        'rounded-l' => 'rounded-s', 'rounded-r' => 'rounded-e',
        'rounded-tl' => 'rounded-ss', 'rounded-tr' => 'rounded-se',
        'rounded-bl' => 'rounded-es', 'rounded-br' => 'rounded-ee',
        'border-l' => 'border-s', 'border-r' => 'border-e',
    ];

    /**
     * @return list<array{match: string, suggestion: string}>
     */
    public static function inLine(string $line): array
    {
        $findings = [];

        preg_match_all(self::TOKEN, $line, $tokens);

        foreach ($tokens[0] as $token) {
            $finding = self::inToken($token);

            if ($finding !== null) {
                $findings[] = $finding;
            }
        }

        foreach (self::DECLARATIONS as $pattern) {
            preg_match_all($pattern, $line, $matches);

            foreach ($matches[1] as $declaration) {
                $findings[] = ['match' => $declaration, 'suggestion' => self::logicalDeclaration($declaration)];
            }
        }

        return $findings;
    }

    /**
     * @return array{match: string, suggestion: string}|null
     */
    public static function inToken(string $token): ?array
    {
        $variants = self::splitVariants($token);
        $utility = array_pop($variants);

        if ($utility === null || $utility === '' || self::isDirectionAware($variants)) {
            return null;
        }

        // Important modifier: "!ml-2" (Tailwind 3 style) or "ml-2!" (Tailwind 4 style).
        $importantPrefix = str_starts_with($utility, '!') ? '!' : '';
        $importantSuffix = str_ends_with($utility, '!') ? '!' : '';
        $utility = trim($utility, '!');

        $negative = str_starts_with($utility, '-') ? '-' : '';
        $utility = ltrim($utility, '-');

        foreach (self::UTILITIES as $pattern) {
            if (preg_match($pattern, $utility, $match) === 1) {
                $logical = self::LOGICAL[$match[1]].substr($utility, strlen($match[1]));

                return [
                    'match' => $token,
                    'suggestion' => implode(':', [...$variants, '']).$importantPrefix.$negative.$logical.$importantSuffix,
                ];
            }
        }

        return null;
    }

    /**
     * Splits "md:hover:ml-4" into ["md", "hover", "ml-4"], ignoring colons inside brackets and parentheses.
     *
     * @return list<string>
     */
    private static function splitVariants(string $class): array
    {
        $parts = [];
        $current = '';
        $depth = 0;

        foreach (mb_str_split($class) as $character) {
            if ($character === '[' || $character === '(') {
                $depth++;
            } elseif (($character === ']' || $character === ')') && $depth > 0) {
                $depth--;
            } elseif ($character === ':' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $current .= $character;
        }

        $parts[] = $current;

        return $parts;
    }

    /**
     * @param  list<string>  $variants
     */
    private static function isDirectionAware(array $variants): bool
    {
        foreach ($variants as $variant) {
            if (in_array($variant, ['rtl', 'ltr'], true) || preg_match('/dir=["\']?(?:rtl|ltr)/', $variant) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function logicalDeclaration(string $declaration): string
    {
        $declaration = strtolower($declaration);

        if (preg_match('/^(margin|padding|border)-(left|right)(-width|-style|-color)?$/', $declaration, $match) === 1) {
            return $match[1].'-inline-'.($match[2] === 'left' ? 'start' : 'end').($match[3] ?? '');
        }

        return (string) preg_replace_callback(
            '/^(text-align|float|clear)(\s*:\s*)(left|right)$/',
            static fn (array $match): string => $match[1].$match[2].($match[1] === 'text-align' ? '' : 'inline-').($match[3] === 'left' ? 'start' : 'end'),
            $declaration,
        );
    }
}
