<?php

use App\Actions\Partners\ApprovePartnerApplication;
use App\Actions\Partners\PartnerApplicationDecisionRefused;
use App\Actions\Partners\RejectPartnerApplication;
use App\Actions\Partners\ResendPartnerInvitation;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\OrganizationMemberRole;
use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnerTier;
use App\Enums\Role;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ListPartnerApplications;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ViewPartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Models\Activity;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Partners\PartnerApplicationApproved;
use App\Notifications\Partners\PartnerApplicationRejected;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Review of partner applications (contract §7.3, §9.2 T3): approval creates the organisation and an institution-less
 * partner account and e-mails a single-use invitation; rejection needs a reason; decisions happen once; the
 * invitation can be resent to a partner who never signed in, which kills the older links.
 */

beforeEach(function (): void {
    Notification::fake();

    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

/**
 * @return array<string, mixed>
 */
function partnerApprovalData(array $overrides = []): array
{
    return array_replace([
        'name' => ['ar' => 'تعاونية واحة النخيل', 'fr' => 'Coopérative Oasis des Palmiers', 'en' => 'Palm Oasis Cooperative'],
        'type' => OrganizationType::Cooperative->value,
        'tier' => PartnerTier::Supporting->value,
        'is_public' => false,
    ], $overrides);
}

describe('approve', function (): void {
    it('creates the organisation, the partner account and its membership, then e-mails the invitation', function (): void {
        $application = PartnerApplication::factory()->create([
            'contact_name' => 'Salima Bensalah',
            'contact_name_ar' => 'سليمة بن صالح',
            'contact_email' => 'salima.bensalah@example.com',
            'website' => 'https://oasis.example.com',
            'city' => 'Ghardaïa',
            'locale' => 'fr',
        ]);

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->callAction('approve', data: partnerApprovalData())
            ->assertHasNoActionErrors()
            ->assertNotified(__('partners.applications.actions.approve.success'));

        $application->refresh();
        $organization = Organization::query()->sole();
        $partner = User::withoutInstitutionScope()->where('email', 'salima.bensalah@example.com')->sole();

        expect($application->status)->toBe(PartnerApplicationStatus::Approved)
            ->and($application->reviewed_by)->toBe($this->admin->id)
            ->and($application->reviewed_at)->not->toBeNull()
            ->and($application->organization_id)->toBe($organization->id)
            ->and($application->user_id)->toBe($partner->id)
            ->and($organization->getTranslations('name'))->toEqual([
                'ar' => 'تعاونية واحة النخيل',
                'fr' => 'Coopérative Oasis des Palmiers',
                'en' => 'Palm Oasis Cooperative',
            ])
            ->and($organization->type)->toBe(OrganizationType::Cooperative)
            ->and($organization->tier)->toBe(PartnerTier::Supporting)
            ->and($organization->is_public)->toBeFalse()
            ->and($organization->is_active)->toBeTrue()
            ->and($organization->website)->toBe('https://oasis.example.com')
            ->and($organization->email)->toBeNull()
            ->and($organization->partnership_started_at?->toDateString())->toBe(now()->toDateString())
            ->and($partner->institution_id)->toBeNull()
            ->and($partner->name)->toBe('Salima Bensalah')
            ->and($partner->name_ar)->toBe('سليمة بن صالح')
            ->and($partner->status)->toBe(AccountStatus::Active)
            ->and($partner->email_verified_at)->toBeNull()
            ->and($partner->locale)->toBe(Locale::Fr)
            ->and($partner->consent_version)->toBe($application->consent_version)
            ->and($partner->privacy_consent_at?->toDateTimeString())->toBe($application->privacy_consent_at->toDateTimeString())
            ->and($partner->getRoleNames()->all())->toBe([Role::Partner->value])
            ->and($partner->profile)->toBeNull()
            ->and($organization->members()->sole()->getKey())->toBe($partner->id)
            ->and($organization->owners()->count())->toBe(1);

        $events = Activity::query()
            ->where('subject_type', $application->getMorphClass())
            ->where('subject_id', $application->id)
            ->pluck('event')
            ->all();

        expect($events)->toContain(ApprovePartnerApplication::EVENT_APPROVED, ApprovePartnerApplication::EVENT_INVITATION_SENT)
            ->and($events)->not->toContain('updated');

        Notification::assertSentTo($application, PartnerApplicationApproved::class, function (PartnerApplicationApproved $notification) use ($partner): bool {
            $request = request()->create($notification->invitationUrl);

            return str_contains($notification->invitationUrl, '/invitation/'.$partner->uuid)
                && $request->query('h') === $partner->invitationHash()
                && app('url')->hasValidSignature($request);
        });
    });

    it('creates an institution-less partner even when the reviewer views one institution', function (): void {
        $institution = createInstitution();
        CurrentInstitution::instance()->viewAs($institution->id);

        $application = PartnerApplication::factory()->create(['contact_email' => 'switched.review@example.com']);

        Livewire::test(ListPartnerApplications::class)
            ->callAction(TestAction::make('approve')->table($application), data: partnerApprovalData())
            ->assertHasNoActionErrors();

        $partner = User::withoutInstitutionScope()->where('email', 'switched.review@example.com')->sole();

        expect($partner->institution_id)->toBeNull()
            ->and(CurrentInstitution::instance()->id())->toBe($institution->id);
    });

    it('prefills the organisation names and type from the application', function (): void {
        $application = PartnerApplication::factory()->create([
            'organization_name' => 'Association Tafilelt',
            'organization_type' => OrganizationType::Association,
        ]);

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->mountAction('approve')
            ->assertSchemaStateSet([
                'name.ar' => 'Association Tafilelt',
                'name.fr' => 'Association Tafilelt',
                'name.en' => 'Association Tafilelt',
                'type' => OrganizationType::Association,
                'tier' => null,
                'is_public' => false,
            ]);
    });

    it('requires the Arabic organisation name', function (): void {
        $application = PartnerApplication::factory()->create();

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->callAction('approve', data: partnerApprovalData(['name' => ['ar' => '', 'fr' => 'Nom', 'en' => null]]))
            ->assertHasActionErrors(['name.ar' => 'required']);

        expect($application->refresh()->isPending())->toBeTrue()
            ->and(Organization::query()->count())->toBe(0);
    });

    it('refuses when the contact e-mail already belongs to an account, deleted ones included', function (bool $trashed): void {
        $existing = createUser(Role::Student, ['email' => 'already.member@example.com']);

        if ($trashed) {
            $existing->delete();
        }

        $application = PartnerApplication::factory()->create(['contact_email' => 'Already.Member@example.com']);

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->callAction('approve', data: partnerApprovalData())
            ->assertNotified(__('partners.errors.refused_title'));

        expect($application->refresh()->isPending())->toBeTrue()
            ->and(Organization::query()->count())->toBe(0)
            ->and(User::withoutInstitutionScope()->withTrashed()->where('email', 'already.member@example.com')->count())->toBe(1);

        Notification::assertNothingSent();
    })->with(['active account' => false, 'deleted account' => true]);

    it('decides an application only once', function (): void {
        $application = PartnerApplication::factory()->create();

        app(ApprovePartnerApplication::class)->handle($application, partnerApprovalData(), $this->admin);

        expect(fn () => app(RejectPartnerApplication::class)->handle($application, 'Trop tard.', $this->admin))
            ->toThrow(HttpException::class);

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->assertActionHidden('approve')
            ->assertActionHidden('reject');

        expect(Organization::query()->count())->toBe(1);
    });

    it('refuses a stale approval of an application decided in the meantime', function (): void {
        $application = PartnerApplication::factory()->create();
        $stale = PartnerApplication::query()->findOrFail($application->id);

        app(RejectPartnerApplication::class)->handle($application, 'Hors périmètre du programme.', $this->admin);

        expect($stale->isPending())->toBeTrue()
            ->and(fn () => app(ApprovePartnerApplication::class)->handle($stale, partnerApprovalData(), $this->admin))
            ->toThrow(PartnerApplicationDecisionRefused::class, __('partners.errors.not_pending'));

        expect(Organization::query()->count())->toBe(0)
            ->and(User::withoutInstitutionScope()->where('email', $application->contact_email)->exists())->toBeFalse();
    });

    it('refuses a withdrawn application', function (): void {
        $application = PartnerApplication::factory()->create();
        $application->delete();

        expect(fn () => app(ApprovePartnerApplication::class)->handle($application, partnerApprovalData(), $this->admin))
            ->toThrow(HttpException::class);

        expect(Organization::query()->count())->toBe(0);
    });
});

describe('reject', function (): void {
    it('stores the reason, writes one audit entry and e-mails the reason', function (): void {
        $application = PartnerApplication::factory()->create(['locale' => 'en']);

        Livewire::test(ListPartnerApplications::class)
            ->callAction(TestAction::make('reject')->table($application), data: ['reason' => 'Our programme does not cover this field yet.'])
            ->assertHasNoActionErrors()
            ->assertNotified(__('partners.applications.actions.reject.success'));

        $application->refresh();

        expect($application->status)->toBe(PartnerApplicationStatus::Rejected)
            ->and($application->decision_note)->toBe('Our programme does not cover this field yet.')
            ->and($application->reviewed_by)->toBe($this->admin->id)
            ->and($application->organization_id)->toBeNull()
            ->and(Organization::query()->count())->toBe(0);

        $entries = Activity::query()
            ->where('subject_type', $application->getMorphClass())
            ->where('subject_id', $application->id)
            ->where('event', '!=', 'created')
            ->get();

        expect($entries)->toHaveCount(1);

        $entry = $entries->sole();

        expect($entry->event)->toBe(RejectPartnerApplication::EVENT_REJECTED)
            ->and($entry->causer_id)->toBe($this->admin->id)
            ->and($entry->institution_id)->toBeNull();

        Notification::assertSentTo(
            $application,
            PartnerApplicationRejected::class,
            fn (PartnerApplicationRejected $notification): bool => $notification->reason === 'Our programme does not cover this field yet.',
        );
    });

    it('needs a reason', function (): void {
        $application = PartnerApplication::factory()->create();

        Livewire::test(ListPartnerApplications::class)
            ->callAction(TestAction::make('reject')->table($application), data: ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);

        expect($application->refresh()->isPending())->toBeTrue();

        expect(fn () => app(RejectPartnerApplication::class)->handle($application, '   ', $this->admin))
            ->toThrow(PartnerApplicationDecisionRefused::class);
    });

    it('renders the rejection e-mail with the reason and the retention period', function (): void {
        $application = PartnerApplication::factory()->create(['locale' => 'fr', 'organization_name' => 'Atelier Mozabite']);

        app()->setLocale('fr');
        $mail = (new PartnerApplicationRejected('Hors périmètre.', 'Atelier Mozabite', 'Nadia'))->toMail($application);

        expect($mail->subject)->toBe(__('partners.mail.rejected.subject', ['app' => __('asr.short_name')]))
            ->and($mail->greeting)->toBe(__('partners.mail.greeting', ['name' => 'Nadia']))
            ->and(implode(' ', $mail->introLines))->toContain('Hors périmètre.', 'Atelier Mozabite', (string) config('asr.partners.rejected_retention_days'))
            ->and($application->preferredLocale())->toBe('fr');
    });
});

describe('resend the invitation', function (): void {
    it('rotates the password so the old link dies, sends a new link and logs it', function (): void {
        $application = PartnerApplication::factory()->create(['contact_email' => 'resend.me@example.com']);
        app(ApprovePartnerApplication::class)->handle($application, partnerApprovalData(), $this->admin);

        $oldUrl = null;
        Notification::assertSentTo($application, PartnerApplicationApproved::class, function (PartnerApplicationApproved $notification) use (&$oldUrl): bool {
            $oldUrl = $notification->invitationUrl;

            return true;
        });

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->assertActionVisible('resendInvitation')
            ->callAction('resendInvitation')
            ->assertNotified(__('partners.applications.actions.resend.success'));

        $partner = User::withoutInstitutionScope()->where('email', 'resend.me@example.com')->sole();
        $newUrl = null;

        Notification::assertSentTo($partner, PartnerApplicationApproved::class, function (PartnerApplicationApproved $notification) use (&$newUrl): bool {
            $newUrl = $notification->invitationUrl;

            return true;
        });

        expect(Activity::query()
            ->where('subject_type', $application->getMorphClass())
            ->where('subject_id', $application->id)
            ->where('event', ApprovePartnerApplication::EVENT_INVITATION_SENT)
            ->count())->toBe(2);

        auth()->logout();

        $this->get($oldUrl)->assertForbidden();
        $this->get($newUrl)->assertRedirect();
    });

    it('is not offered once the partner has signed in, nor for pending or rejected applications', function (): void {
        $approved = PartnerApplication::factory()->create();
        app(ApprovePartnerApplication::class)->handle($approved, partnerApprovalData(), $this->admin);
        $approved->refresh()->user?->forceFill(['last_login_at' => now()])->save();

        $pending = PartnerApplication::factory()->create();
        $rejected = PartnerApplication::factory()->rejected()->create();

        Livewire::test(ListPartnerApplications::class, ['activeTab' => 'all'])
            ->assertActionHidden(TestAction::make('resendInvitation')->table($approved->refresh()))
            ->assertActionHidden(TestAction::make('resendInvitation')->table($pending))
            ->assertActionHidden(TestAction::make('resendInvitation')->table($rejected));

        expect(fn () => app(ResendPartnerInvitation::class)->handle($approved, $this->admin))
            ->toThrow(PartnerApplicationDecisionRefused::class);
    });

    it('is not offered once the partner has accepted the invitation and chosen a password, even before signing in', function (): void {
        $application = PartnerApplication::factory()->create(['contact_email' => 'accepted.partner@example.com']);
        app(ApprovePartnerApplication::class)->handle($application, partnerApprovalData(), $this->admin);

        $invitationUrl = null;
        Notification::assertSentTo($application, PartnerApplicationApproved::class, function (PartnerApplicationApproved $notification) use (&$invitationUrl): bool {
            $invitationUrl = $notification->invitationUrl;

            return true;
        });

        auth()->logout();

        $location = (string) $this->get($invitationUrl)->assertRedirect()->headers->get('Location');

        $this->post(route('password.update'), [
            'token' => basename((string) parse_url($location, PHP_URL_PATH)),
            'email' => 'accepted.partner@example.com',
            'password' => 'NewOasis2026Pass',
            'password_confirmation' => 'NewOasis2026Pass',
        ])->assertRedirect(route('login'));

        $partner = User::withoutInstitutionScope()->where('email', 'accepted.partner@example.com')->sole();
        $application->refresh();

        expect($partner->last_login_at)->toBeNull()
            ->and(ResendPartnerInvitation::canResend($this->admin, $application))->toBeFalse()
            ->and(fn () => app(ResendPartnerInvitation::class)->handle($application, $this->admin))
            ->toThrow(PartnerApplicationDecisionRefused::class)
            ->and(Hash::check('NewOasis2026Pass', (string) $partner->refresh()->password))->toBeTrue();

        $this->actingAs($this->admin);

        Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
            ->assertSee(__('partners.applications.fields.account_accepted_never_signed_in', ['email' => 'accepted.partner@example.com']))
            ->assertActionHidden('resendInvitation');
    });
});

describe('authorization', function (): void {
    it('does not let an institution administrator review applications', function (): void {
        $application = PartnerApplication::factory()->create();
        $institutionAdmin = User::factory()->institutionAdmin()->withTwoFactor()->create();

        $this->actingAs($institutionAdmin)
            ->get(PartnerApplicationResource::getUrl('index', panel: 'admin'))
            ->assertForbidden();

        expect(fn () => app(ApprovePartnerApplication::class)->handle($application, partnerApprovalData(), $institutionAdmin))
            ->toThrow(HttpException::class)
            ->and(fn () => app(RejectPartnerApplication::class)->handle($application, 'Non.', $institutionAdmin))
            ->toThrow(HttpException::class)
            ->and($application->refresh()->isPending())->toBeTrue();
    });

    it('attaches the partner as the owner of its organisation', function (): void {
        $application = PartnerApplication::factory()->create();

        $organization = app(ApprovePartnerApplication::class)->handle($application, partnerApprovalData(), $this->admin);

        expect($organization->members()->sole()->getAttribute('pivot')->role)->toBe(OrganizationMemberRole::Owner->value);
    });
});
