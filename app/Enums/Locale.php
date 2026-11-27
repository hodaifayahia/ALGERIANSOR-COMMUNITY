<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Carbon\Carbon;
use Filament\Support\Contracts\HasLabel;

/**
 * Supported interface and content locales. Arabic is the default (RTL).
 */
enum Locale: string implements HasLabel
{
    use HasTranslatedLabel;

    case Ar = 'ar';
    case Fr = 'fr';
    case En = 'en';

    /**
     * The application default locale (`app.locale`), falling back to Arabic.
     */
    public static function default(): self
    {
        $configured = config('app.locale');

        return (is_string($configured) ? self::tryFrom($configured) : null) ?? self::Ar;
    }

    /**
     * The best supported locale for an `Accept-Language` header, honouring q-values; null when none matches.
     */
    public static function fromAcceptLanguage(?string $header): ?self
    {
        if ($header === null || trim($header) === '') {
            return null;
        }

        $candidates = [];

        foreach (explode(',', $header) as $position => $part) {
            $segments = explode(';', trim($part));
            $tag = strtolower(trim($segments[0]));
            $quality = 1.0;

            foreach (array_slice($segments, 1) as $parameter) {
                $parameter = trim($parameter);

                if (str_starts_with($parameter, 'q=')) {
                    $quality = (float) substr($parameter, 2);
                }
            }

            if ($tag === '' || $quality <= 0.0) {
                continue;
            }

            $primary = explode('-', str_replace('_', '-', $tag))[0];
            $locale = self::tryFrom($primary);

            if ($locale !== null) {
                $candidates[] = ['locale' => $locale, 'quality' => $quality, 'position' => $position];
            }
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, static fn (array $a, array $b): int => [$b['quality'], $a['position']] <=> [$a['quality'], $b['position']]);

        return $candidates[0]['locale'];
    }

    /**
     * Text direction for the locale: `rtl` or `ltr`.
     */
    public function direction(): string
    {
        return $this === self::Ar ? 'rtl' : 'ltr';
    }

    public function isRtl(): bool
    {
        return $this->direction() === 'rtl';
    }

    /**
     * The name of the language written in that language (for language switchers).
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::Ar => 'العربية',
            self::Fr => 'Français',
            self::En => 'English',
        };
    }

    /**
     * The ICU locale numbers are formatted with: Arabic always uses Latin digits (`ar@numbers=latn`), as written in
     * Algeria and like the public site (resources/js/lib/format.ts). Plain `ar` gives Arabic-Indic digits with older
     * ICU versions (such as the hosting's ICU 71) and Latin ones with newer ones: the explicit keyword keeps every server
     * the same.
     */
    public function numberLocale(): string
    {
        return $this === self::Ar ? 'ar@numbers=latn' : $this->value;
    }

    /**
     * The Carbon locale: Algerian Arabic (`ar_DZ`, Algerian month names) when Carbon ships it, else the language code.
     */
    public function carbonLocale(): string
    {
        if ($this !== self::Ar) {
            return $this->value;
        }

        static $hasAlgerianArabic = null;

        $hasAlgerianArabic ??= in_array('ar_DZ', Carbon::getAvailableLocales(), true);

        return $hasAlgerianArabic ? 'ar_DZ' : 'ar';
    }
}
