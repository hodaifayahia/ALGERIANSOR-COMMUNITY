<?php

namespace App\Support\PublicSite\Agreements;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use Carbon\CarbonImmutable;

/**
 * The ASR cooperation agreement as public pages show it (contract P3-O), resolved in one locale with the
 * placeholder rule applied (unfilled values are null or left out of the lists).
 */
final readonly class AgreementSummary
{
    /**
     * @param  list<array{name: string, represented_by: string|null}>  $parties
     * @param  list<array{party: string|null, text: string, progress: int}>  $commitments
     * @param  list<array{party: string|null, name: string, title: string|null}>  $signatories
     */
    public function __construct(
        public string $title,
        public AgreementStatus $status,
        public ?AgreementType $type,
        public array $parties,
        public array $commitments,
        public ?string $objectives,
        public ?string $reference,
        public ?CarbonImmutable $signedAt,
        public ?CarbonImmutable $startDate,
        public ?CarbonImmutable $endDate,
        public array $signatories,
    ) {}

    /**
     * @return array{title: string, status: string, type: string|null, parties: list<array{name: string, represented_by: string|null}>, commitments: list<array{party: string|null, text: string, progress: int}>, objectives: string|null, reference: string|null, signed_at: string|null, start_date: string|null, end_date: string|null, signatories: list<array{party: string|null, name: string, title: string|null}>}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'status' => $this->status->value,
            'type' => $this->type?->value,
            'parties' => $this->parties,
            'commitments' => $this->commitments,
            'objectives' => $this->objectives,
            'reference' => $this->reference,
            'signed_at' => $this->signedAt?->toDateString(),
            'start_date' => $this->startDate?->toDateString(),
            'end_date' => $this->endDate?->toDateString(),
            'signatories' => $this->signatories,
        ];
    }
}
