<?php

namespace App\Support\PublicSite\Agreements;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\LocalizedValue;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Phase 3 agreement source: the `agreement_*` properties of CompanyProfileSettings (contract P3-O, §2.6).
 */
final class SettingsAgreementSource implements AgreementSource
{
    public function current(?string $locale = null): ?AgreementSummary
    {
        $locale ??= app()->getLocale();
        $text = fn (mixed $value): ?string => self::stringOrNull(LocalizedValue::resolve($value, $locale));

        $title = $text($this->setting('agreement_title'));

        if ($title === null) {
            return null;
        }

        $parties = [];

        foreach ($this->listSetting('agreement_parties') as $party) {
            $name = $text($party['name'] ?? null);

            if ($name !== null) {
                $parties[] = ['name' => $name, 'represented_by' => $text($party['represented_by'] ?? null)];
            }
        }

        $commitments = [];

        foreach ($this->listSetting('agreement_commitments') as $commitment) {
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

        foreach ($this->listSetting('agreement_signatories') as $signatory) {
            $name = $text($signatory['name'] ?? null);

            if ($name !== null) {
                $signatories[] = [
                    'party' => self::stringOrNull($signatory['party'] ?? null),
                    'name' => $name,
                    'title' => $text($signatory['title'] ?? null),
                ];
            }
        }

        $status = $this->setting('agreement_status');
        $type = $this->setting('agreement_type');

        return new AgreementSummary(
            title: $title,
            status: (is_string($status) ? AgreementStatus::tryFrom($status) : null) ?? AgreementStatus::Proposed,
            type: is_string($type) ? AgreementType::tryFrom($type) : null,
            parties: $parties,
            commitments: $commitments,
            objectives: $text($this->setting('agreement_objectives')),
            reference: $text($this->setting('agreement_reference')),
            signedAt: self::date($this->setting('agreement_signed_at')),
            startDate: self::date($this->setting('agreement_start_date')),
            endDate: self::date($this->setting('agreement_end_date')),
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
        $property = CompanyProfileManifest::PROPERTY_MAP[$manifestPath] ?? null;

        if ($property === null || ! str_starts_with($property, 'agreement_')) {
            return null;
        }

        return $this->setting($property);
    }

    private function setting(string $property): mixed
    {
        return CompanyProfileSettings::valueOrDefault($property);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listSetting(string $property): array
    {
        $value = $this->setting($property);

        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value)?->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
