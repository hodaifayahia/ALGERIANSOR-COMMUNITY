<?php

namespace App\Support\Recognition;

use App\Models\Certificate;
use RuntimeException;

/**
 * Public certificate codes (Phase 8 contract ADR P8-K): `ASR-XXXX-XXXX` in Crockford base32 without I, L, O and U,
 * drawn with random_int and unique across institutions; normalize() reads what a visitor typed.
 */
final class CertificateCode
{
    public const string ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const string PREFIX = 'ASR';

    private const int ATTEMPTS = 5;

    /**
     * A new code no certificate uses yet (5 attempts).
     */
    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $code = self::PREFIX.'-'.$this->block().'-'.$this->block();

            /** Codes are unique platform-wide: the check ignores the institution scope. */
            if (! Certificate::withoutInstitutionScope()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique certificate code.');
    }

    /**
     * The canonical code of a visitor's input (case and spaces ignored, dashes optional, `ASR` prefix optional), or
     * null when it cannot be a certificate code.
     */
    public function normalize(string $input): ?string
    {
        $compact = strtoupper((string) preg_replace('/[\s\-_]+/u', '', $input));

        if (str_starts_with($compact, self::PREFIX)) {
            $compact = substr($compact, strlen(self::PREFIX));
        }

        // Crockford decoding: letters read as digits.
        $compact = strtr($compact, ['O' => '0', 'I' => '1', 'L' => '1']);

        if (strlen($compact) !== 8 || strspn($compact, self::ALPHABET) !== 8) {
            return null;
        }

        return self::PREFIX.'-'.substr($compact, 0, 4).'-'.substr($compact, 4, 4);
    }

    private function block(): string
    {
        $block = '';

        for ($index = 0; $index < 4; $index++) {
            $block .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $block;
    }
}
