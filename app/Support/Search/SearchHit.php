<?php

namespace App\Support\Search;

use App\Enums\SearchType;
use Carbon\CarbonInterface;

/**
 * One search result (Phase 9 contract §6.1): a DTO, never a model. The excerpt is plain text of at most 160
 * characters; `titleLang` is set when a translatable title fell back to another locale (for the `lang` attribute).
 */
final readonly class SearchHit
{
    public function __construct(
        public SearchType $type,
        public string $title,
        public ?string $excerpt,
        public string $url,
        public ?CarbonInterface $date,
        public ?string $titleLang = null,
    ) {}
}
