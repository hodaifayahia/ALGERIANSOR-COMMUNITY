<?php

namespace App\Support\Partners;

use App\Models\Agreement;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\Agreements\AgreementSummary;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\LocalizedValue;
use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * The ASR agreement read from the registry's primary agreement (Phase 8 contract ADR P8-D, amends ADR-062): the
 * agreement flagged `is_primary` (oldest when several), never "the first record", so adding or deleting partner
 * agreements never changes the public pages. Same summary, placeholder rule, required fields and raw values as the
 * Phase 3 settings source; `agreement.document` is the primary agreement's signed PDF (its file name, never public).
 */
final class RegistryAgreementSource implements AgreementSource
{
    public function __construct(private readonly AgreementRegistry $registry) {}

    public function current(?string $locale = null): ?AgreementSummary
    {
        $agreement = $this->registry->primary();

        if ($agreement === null) {
            return null;
        }

        $locale ??= app()->getLocale();
        $text = fn (mixed $value): ?string => self::stringOrNull(LocalizedValue::resolve($value, $locale));

        $title = $text($agreement->getTranslations('title'));

        if ($title === null) {
            return null;
        }

        $parties = [];

        foreach (self::list($agreement->parties) as $party) {
            $name = $text($party['name'] ?? null);

            if ($name !== null) {
                $parties[] = ['name' => $name, 'represented_by' => $text($party['represented_by'] ?? null)];
            }
        }

        $commitments = [];

        foreach (self::list($agreement->commitments) as $commitment) {
            $commitmentText = $text($commitment['text'] ?? null);

            if ($commitmentText !== null) {
                $commitments[] = [
                    'party' => self::stringOrNull($commitment['party'] ?? null),
                    'text' => $commitmentText,
                    'progress' => max(0, min(100, (int) ($commitment['progress'] ?? 0))),
                ];
            }
        }

        $signatories = [];

        foreach (self::list($agreement->signatories) as $signatory) {
            $name = $text($signatory['name'] ?? null);

            if ($name !== null) {
                $signatories[] = [
                    'party' => self::stringOrNull($signatory['party'] ?? null),
                    'name' => $name,
                    'title' => $text($signatory['title'] ?? null),
                ];
            }
        }

        return new AgreementSummary(
            title: $title,
            status: $agreement->status,
            type: $agreement->type,
            parties: $parties,
            commitments: $commitments,
            objectives: $text($agreement->getTranslations('objectives')),
            reference: $text($agreement->reference),
            signedAt: self::date($agreement->signed_at),
            startDate: self::date($agreement->start_date),
            endDate: self::date($agreement->end_date),
            signatories: $signatories,
        );
    }

    public function requiredFields(): array
    {
        $required = [];

        foreach (CompanyProfileManifest::fields() as $field) {
            if (str_starts_with($field->path, 'agreement.') && $field->required !== false) {
                $required[$field->path] = $field->required === true ? true : 'when_signed';
            }
        }

        return $required;
    }

    public function rawValue(string $manifestPath): mixed
    {
        $agreement = $this->registry->primary();
        $key = CompanyProfileManifest::PROPERTY_MAP[$manifestPath] ?? null;

        if ($agreement === null || $key === null) {
            return null;
        }

        if ($key === 'agreement_document') {
            return $agreement->getFirstMedia(Agreement::DOCUMENT_COLLECTION)?->file_name;
        }

        $column = AgreementRegistry::PROFILE_COLUMNS[$key] ?? null;

        if ($column === null) {
            return null;
        }

        if (in_array($column, $agreement->translatable, true)) {
            return $agreement->getTranslations($column);
        }

        $value = $agreement->getAttribute($column);

        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            default => $value,
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function list(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private static function date(?DateTimeInterface $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::instance($value)->startOfDay();
    }
}
