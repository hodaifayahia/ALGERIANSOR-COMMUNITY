<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationType;
use App\Enums\PartnershipInterest;
use App\Enums\Role;
use App\Http\Requests\Partners\StorePartnerApplicationRequest;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Partners\NewPartnerApplication;
use App\Notifications\Partners\PartnerApplicationReceived;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public "Become a partner" form (ADR-044, Phase 2 contract §7.5). The route runs platform-wide
 * (`institution.public`, D20); partner applications are platform-level anyway (D11).
 *
 * Anti-spam (D16): the route's loose request limit (`throttle:partner-application`), an accessible honeypot, and
 * limits counted on successful submissions only (per IP address and hour, per e-mail address and day), so an
 * applicant who only made typing mistakes is never locked out.
 */
class PartnerApplicationController extends Controller
{
    /** One-shot session flag that turns the page into its thank-you state after a submission. */
    public const string SUBMITTED_FLASH = 'partner_application_submitted';

    public const int IP_DECAY_SECONDS = 3600;

    public const int EMAIL_DECAY_SECONDS = 86400;

    public function create(Request $request): Response
    {
        return Inertia::render('partners/Apply', [
            'applicationsOpen' => StorePartnerApplicationRequest::applicationsOpen(),
            'submitted' => $request->hasSession() && $request->session()->get(self::SUBMITTED_FLASH) === true,
            'organizationTypes' => self::options(OrganizationType::options()),
            'interests' => self::options(PartnershipInterest::options()),
            'consentVersion' => (string) config('asr.privacy.consent_version'),
            'rejectedRetentionDays' => (int) config('asr.partners.rejected_retention_days'),
            'messageMaxLength' => StorePartnerApplicationRequest::MESSAGE_MAX_LENGTH,
        ]);
    }

    public function store(StorePartnerApplicationRequest $request): RedirectResponse
    {
        if ($request->isSpam()) {
            return $this->submitted();
        }

        /** @var array{organization_name: string, organization_type: string, website?: string|null, city?: string|null, contact_name: string, contact_name_ar?: string|null, contact_role?: string|null, contact_email: string, contact_phone?: string|null, interests: list<string>, message?: string|null} $data */
        $data = $request->validated();

        $ipKey = self::ipKey((string) $request->ip());
        $emailKey = self::emailKey($data['contact_email']);

        if (RateLimiter::tooManyAttempts($ipKey, (int) config('asr.partners.store_limit_per_hour'))
            || RateLimiter::tooManyAttempts($emailKey, (int) config('asr.partners.store_limit_per_day_per_email'))) {
            throw ValidationException::withMessages([
                'contact_email' => __('become-partner.validation.rate_limited'),
            ]);
        }

        DB::transaction(function () use ($data): void {
            $now = now();

            $application = PartnerApplication::create([
                'organization_name' => $data['organization_name'],
                'organization_type' => $data['organization_type'],
                'website' => $data['website'] ?? null,
                'city' => $data['city'] ?? null,
                'contact_name' => $data['contact_name'],
                'contact_name_ar' => $data['contact_name_ar'] ?? null,
                'contact_role' => $data['contact_role'] ?? null,
                'contact_email' => $data['contact_email'],
                'contact_phone' => $data['contact_phone'] ?? null,
                'interests' => $data['interests'],
                'message' => $data['message'] ?? null,
                'locale' => app()->getLocale(),
                'privacy_consent_at' => $now,
                'terms_accepted_at' => $now,
                'consent_version' => (string) config('asr.privacy.consent_version'),
            ]);

            $application->notify(new PartnerApplicationReceived);

            Notification::send(self::reviewers(), new NewPartnerApplication($application));
        });

        RateLimiter::hit($ipKey, self::IP_DECAY_SECONDS);
        RateLimiter::hit($emailKey, self::EMAIL_DECAY_SECONDS);

        return $this->submitted();
    }

    /**
     * The IP address is pseudonymised with a keyed hash, so the cache store never holds it in clear (Law 18-07 data
     * minimisation). An unkeyed hash would be reversible by enumerating the IPv4 space; the application key prevents
     * that, and rotating the key only resets a one-hour counter.
     */
    public static function ipKey(string $ip): string
    {
        return 'partner-application-ip|'.hash_hmac('sha256', $ip, (string) config('app.key'));
    }

    public static function emailKey(string $email): string
    {
        return 'partner-application-email|'.hash('sha256', Str::lower($email));
    }

    /**
     * Active national administrators who may decide on partner applications. Partners are platform-level (D11), so
     * the query is unscoped on purpose; requiring `Access:AllInstitutions` with the admin role keeps institution
     * administrators out even if the role editor granted them the approval permission (D3).
     *
     * @return Collection<int, User>
     */
    public static function reviewers(): Collection
    {
        return User::withoutInstitutionScope()
            ->role(Role::Admin->value)
            ->permission('Approve:PartnerApplication')
            ->permission('Access:AllInstitutions')
            ->active()
            ->get();
    }

    /**
     * The same answer for a stored application and for a dropped bot submission.
     */
    protected function submitted(): RedirectResponse
    {
        return redirect()->route('partners.apply.create')
            ->with('success', __('become-partner.flash.submitted'))
            ->with(self::SUBMITTED_FLASH, true);
    }

    /**
     * @param  array<string, string>  $options
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $options): array
    {
        $list = [];

        foreach ($options as $value => $label) {
            $list[] = ['value' => (string) $value, 'label' => $label];
        }

        return $list;
    }
}
