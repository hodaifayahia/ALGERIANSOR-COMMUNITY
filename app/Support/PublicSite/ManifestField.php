<?php

namespace App\Support\PublicSite;

/**
 * One field of the owner-approved company-profile manifest (database/data/landing/company-profile.json), or of
 * CompanyProfileManifest::ADDITIONAL_FIELDS (contract §2.4, §2.6).
 *
 * - `path`: manifest path (`company.mission`);
 * - `property`: the CompanyProfileSettings property holding it, or null (external target or no setting);
 * - `mapsTo`: an external target (`general.contact_email`, `institution.primary.logo`…) or another store
 *   (`team_members.community`, `media_mentions`), else null;
 * - `required`: true, false or `when_signed` (required while the agreement status is signed or active);
 * - `placeholder`: the `[TO FILL: …]` hint (admin hint of typed fields, docs/CONTENT_TO_FILL.md);
 * - `usage`: section type values (plus `footer`, `legal_privacy`) that show the field;
 * - `adminLocation`: where an administrator edits it.
 */
final readonly class ManifestField
{
    /**
     * @param  bool|'when_signed'  $required
     * @param  array<string, string>  $label
     * @param  list<string>  $usage
     */
    public function __construct(
        public string $path,
        public ?string $property,
        public ?string $mapsTo,
        public string $status,
        public bool|string $required,
        public string $type,
        public bool $translatable,
        public array $label,
        public ?string $placeholder,
        public array $usage,
        public string $adminLocation,
        public mixed $value = null,
    ) {}

    /**
     * Whether the owner still has to provide or confirm the field (rows of docs/CONTENT_TO_FILL.md).
     */
    public function needsOwnerInput(): bool
    {
        return in_array($this->status, ['to_fill', 'confirm'], true);
    }

    /**
     * The field's target: its settings property, else its external target.
     */
    public function target(): ?string
    {
        return $this->property ?? $this->mapsTo;
    }
}
