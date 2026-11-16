<?php

namespace App\Actions\Partners;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\OrganizationMemberRole;
use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnerTier;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Partners\PartnerApplicationApproved;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Approves a pending partner application (ADR-044, D11, D12): in one transaction it creates the organisation, the
 * partner's account (no institution, unusable random password, e-mail not verified yet, consent copied from the
 * application), gives it the `partner` role, attaches it as the organisation's owner and records the decision with
 * two audit entries (`approved`, `invitation_sent`). Once committed, the applicant receives the single-use invitation
 * link (PartnerApplicationApproved).
 *
 * Runs unrestricted: partners are national, so a national administrator switched to one institution must still
 * create an institution-less account (BelongsToInstitution would otherwise default it to the viewed institution).
 */
class ApprovePartnerApplication
{
    public const string EVENT_APPROVED = 'approved';

    public const string EVENT_INVITATION_SENT = 'invitation_sent';

    /**
     * Whether an account (any institution, deleted ones included) already uses the application's contact e-mail.
     * Unscoped on purpose: the e-mail is unique platform-wide.
     */
    public static function contactEmailIsTaken(PartnerApplication $application): bool
    {
        return User::withoutInstitutionScope()
            ->withTrashed()
            ->whereRaw('LOWER(email) = ?', [Str::lower(trim($application->contact_email))])
            ->exists();
    }

    /**
     * @param  array{name?: array<string, string|null>, type?: OrganizationType|string|null, tier?: PartnerTier|string|null, is_public?: bool|null}  $organizationData
     */
    public function handle(PartnerApplication $application, array $organizationData, User $reviewer): Organization
    {
        abort_unless($reviewer->can('approve', $application), 403);

        [$organization, $partner] = CurrentInstitution::instance()->runUnrestricted(
            fn (): array => DB::transaction(fn (): array => $this->approve($application, $organizationData, $reviewer)),
        );

        $application->refresh()->notify(new PartnerApplicationApproved(
            InvitationLink::for($partner),
            (string) $organization->getTranslation('name', $application->locale),
            $application->contact_name,
        ));

        return $organization;
    }

    /**
     * @param  array{name?: array<string, string|null>, type?: OrganizationType|string|null, tier?: PartnerTier|string|null, is_public?: bool|null}  $organizationData
     * @return array{Organization, User}
     */
    protected function approve(PartnerApplication $application, array $organizationData, User $reviewer): array
    {
        $application = PartnerApplication::withTrashed()->lockForUpdate()->findOrFail($application->getKey());

        if (! $application->isPending() || $application->trashed()) {
            throw PartnerApplicationDecisionRefused::notPending();
        }

        if (static::contactEmailIsTaken($application)) {
            throw PartnerApplicationDecisionRefused::emailTaken();
        }

        $organization = Organization::query()->create([
            'name' => $this->organizationName($application, $organizationData['name'] ?? []),
            'type' => $organizationData['type'] ?? $application->organization_type,
            'tier' => filled($organizationData['tier'] ?? null) ? $organizationData['tier'] : null,
            'website' => $application->website,
            'city' => $application->city,
            'is_active' => true,
            'is_public' => (bool) ($organizationData['is_public'] ?? false),
            'partnership_started_at' => now()->toDateString(),
        ]);

        $partner = new User;
        $partner->forceFill([
            'institution_id' => null,
            'name' => $application->contact_name,
            'name_ar' => filled($application->contact_name_ar) ? $application->contact_name_ar : $application->contact_name,
            'email' => Str::lower(trim($application->contact_email)),
            'password' => Str::password(32),
            'status' => AccountStatus::Active,
            'email_verified_at' => null,
            'locale' => Locale::tryFrom($application->locale) ?? Locale::Ar,
            'privacy_consent_at' => $application->privacy_consent_at,
            'terms_accepted_at' => $application->terms_accepted_at,
            'consent_version' => $application->consent_version,
        ])->save();

        $partner->assignRole(Role::Partner->value);

        $organization->members()->attach($partner->getKey(), ['role' => OrganizationMemberRole::Owner->value]);

        activity()->withoutLogging(fn () => $application->forceFill([
            'status' => PartnerApplicationStatus::Approved,
            'reviewed_by' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'organization_id' => $organization->getKey(),
            'user_id' => $partner->getKey(),
        ])->save());

        activity()
            ->performedOn($application)
            ->causedBy($reviewer)
            ->event(self::EVENT_APPROVED)
            ->withChanges([
                'attributes' => [
                    'status' => PartnerApplicationStatus::Approved->value,
                    'organization_id' => $organization->getKey(),
                    'user_id' => $partner->getKey(),
                ],
                'old' => ['status' => PartnerApplicationStatus::Pending->value],
            ])
            ->log(self::EVENT_APPROVED);

        activity()
            ->performedOn($application)
            ->causedBy($reviewer)
            ->event(self::EVENT_INVITATION_SENT)
            ->withProperties(['resent' => false])
            ->log(self::EVENT_INVITATION_SENT);

        return [$organization, $partner];
    }

    /**
     * The translated name entered by the reviewer, Arabic falling back to the name the applicant typed.
     *
     * @param  array<string, string|null>  $names
     * @return array<string, string>
     */
    protected function organizationName(PartnerApplication $application, array $names): array
    {
        $translations = [];

        foreach (Locale::values() as $locale) {
            $value = trim((string) ($names[$locale] ?? ''));

            if ($value !== '') {
                $translations[$locale] = $value;
            }
        }

        $translations[Locale::Ar->value] ??= $application->organization_name;

        return $translations;
    }
}
