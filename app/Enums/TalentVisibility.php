<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Who sees a talent profile (Phase 8 contract ADR P8-B), each level including the previous ones: the owner only, the
 * members of the owner's institution (and national administrators), partners in their panel, then the public
 * `/talents` page (with consent).
 */
enum TalentVisibility: string implements HasLabel
{
    use HasTranslatedLabel;

    case Private = 'private';
    case Institution = 'institution';
    case Partners = 'partners';
    case Public = 'public';

    public function rank(): int
    {
        return match ($this) {
            self::Private => 0,
            self::Institution => 1,
            self::Partners => 2,
            self::Public => 3,
        };
    }

    public function visibleToPartners(): bool
    {
        return $this->rank() >= self::Partners->rank();
    }

    public function isPublic(): bool
    {
        return $this === self::Public;
    }

    /**
     * The values of this level and every wider one.
     *
     * @return list<string>
     */
    public static function atLeast(self $level): array
    {
        return array_values(array_map(
            fn (self $visibility): string => $visibility->value,
            array_filter(self::cases(), fn (self $visibility): bool => $visibility->rank() >= $level->rank()),
        ));
    }
}
