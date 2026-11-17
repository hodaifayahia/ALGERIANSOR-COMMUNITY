<?php

namespace App\Support\PublicSite\Sections;

use App\Enums\SectionSource;

/**
 * A presenter's result: the section `data` and where it came from (contract §3.4).
 */
final readonly class SectionPayload
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public array $data,
        public SectionSource $source,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function live(array $data): self
    {
        return new self($data, SectionSource::Live);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function showcase(array $data): self
    {
        return new self($data, SectionSource::Showcase);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function static(array $data): self
    {
        return new self($data, SectionSource::Static);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function empty(array $data = []): self
    {
        return new self($data, SectionSource::Empty);
    }

    public function isEmpty(): bool
    {
        return $this->source === SectionSource::Empty;
    }
}
