<?php

namespace App\Support\Partners;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Models\Agreement;
use App\Models\User;
use App\Support\PublicSite\CompanyProfileManifest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The ASR (primary) agreement of the registry (Phase 8 contract §6, ADR P8-D/P8-E): markPrimary() unsets the others in
 * one transaction; profileAttributes() turns the former `agreement_*` company-profile values (settings rows or the
 * manifest defaults) into agreement attributes, shared by the settings migration and PublicSiteSeeder.
 */
final class AgreementRegistry
{
    public const string EVENT_PRIMARY_SET = 'agreement_primary_set';

    /**
     * The `agreement_*` company-profile keys (Phase 3 settings shapes) => agreement columns.
     *
     * @var array<string, string>
     */
    public const array PROFILE_COLUMNS = [
        'agreement_title' => 'title',
        'agreement_status' => 'status',
        'agreement_type' => 'type',
        'agreement_parties' => 'parties',
        'agreement_commitments' => 'commitments',
        'agreement_objectives' => 'objectives',
        'agreement_reference' => 'reference',
        'agreement_signed_at' => 'signed_at',
        'agreement_start_date' => 'start_date',
        'agreement_end_date' => 'end_date',
        'agreement_signatories' => 'signatories',
        'agreement_responsible_persons' => 'responsible_persons',
    ];

    public function markPrimary(User $actor, Agreement $agreement): void
    {
        Gate::forUser($actor)->authorize('markPrimary', $agreement);

        if ($agreement->trashed()) {
            throw AgreementsException::because('trashed');
        }

        DB::transaction(function () use ($actor, $agreement): void {
            Agreement::withTrashed()
                ->whereKeyNot($agreement->getKey())
                ->where('is_primary', true)
                ->update(['is_primary' => false]);

            activity()->withoutLogging(fn (): bool => $agreement->forceFill(['is_primary' => true])->save());

            activity()
                ->performedOn($agreement)
                ->causedBy($actor)
                ->event(self::EVENT_PRIMARY_SET)
                ->log(self::EVENT_PRIMARY_SET);
        });
    }

    public function primary(): ?Agreement
    {
        return Agreement::query()->primary()->first();
    }

    /**
     * Creates the ASR agreement from the company-profile manifest when the registry has no primary agreement (trashed
     * ones included, so an agreement deleted by an administrator is never brought back). Used by PublicSiteSeeder.
     */
    public function ensurePrimaryFromManifest(): ?Agreement
    {
        if (Agreement::withTrashed()->where('is_primary', true)->exists()) {
            return null;
        }

        $attributes = self::profileAttributes(self::manifestValues());

        if ($attributes === null) {
            return null;
        }

        return Agreement::query()->create([...$attributes, 'is_primary' => true]);
    }

    /**
     * The `agreement_*` defaults of the company-profile manifest (rule P3-E).
     *
     * @return array<string, mixed>
     */
    public static function manifestValues(): array
    {
        return array_intersect_key(CompanyProfileManifest::defaults(), self::PROFILE_COLUMNS);
    }

    /**
     * Agreement attributes from `agreement_*` values, or null when no locale holds a title (contract P8-E).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>|null
     */
    public static function profileAttributes(array $values): ?array
    {
        $title = self::translations($values['agreement_title'] ?? null);

        if ($title === []) {
            return null;
        }

        $status = is_string($values['agreement_status'] ?? null) ? AgreementStatus::tryFrom($values['agreement_status']) : null;
        $type = is_string($values['agreement_type'] ?? null) ? AgreementType::tryFrom($values['agreement_type']) : null;

        return [
            'title' => $title,
            'status' => ($status ?? AgreementStatus::Proposed)->value,
            'type' => $type?->value,
            'parties' => self::list($values['agreement_parties'] ?? null),
            'commitments' => self::list($values['agreement_commitments'] ?? null),
            'objectives' => self::translations($values['agreement_objectives'] ?? null) ?: null,
            'reference' => self::string($values['agreement_reference'] ?? null),
            'signed_at' => self::string($values['agreement_signed_at'] ?? null),
            'start_date' => self::string($values['agreement_start_date'] ?? null),
            'end_date' => self::string($values['agreement_end_date'] ?? null),
            'signatories' => self::list($values['agreement_signatories'] ?? null),
            'responsible_persons' => self::string($values['agreement_responsible_persons'] ?? null),
        ];
    }

    /**
     * The filled translations of a value (a plain string counts as Arabic).
     *
     * @return array<string, string>
     */
    private static function translations(mixed $value): array
    {
        if (is_string($value)) {
            $value = ['ar' => $value];
        }

        if (! is_array($value)) {
            return [];
        }

        $filled = [];

        foreach ($value as $locale => $text) {
            if (is_string($locale) && is_string($text) && trim($text) !== '') {
                $filled[$locale] = $text;
            }
        }

        return $filled;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function list(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
