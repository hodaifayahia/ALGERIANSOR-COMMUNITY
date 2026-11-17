<?php

namespace App\Actions\Account;

use App\Enums\PartnershipInterest;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\ContactMessage;
use App\Models\Device;
use App\Models\NewsletterSubscriber;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\Testimonial;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use App\Providers\AdministrationServiceProvider;
use App\Support\Announcements\AnnouncementEraser;
use App\Support\Certificates\CertificateEraser;
use App\Support\Community\CommunityEraser;
use App\Support\Events\EventEraser;
use App\Support\Incubator\IncubatorEraser;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Messaging\MessagingEraser;
use App\Support\Projects\ProjectEraser;
use App\Support\Recognition\RecognitionEraser;
use App\Support\Talents\TalentEraser;
use App\Support\Volunteering\VolunteeringEraser;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * "Download my data" (Law 18-07, right of access): everything the platform stores about a member, as
 * a JSON-ready array: account, institution, profile (with the graduation fields of alumni), causes, roles,
 * partner organisation memberships and the partner application that created the account, consents, the
 * activity log entries about the member or made by them (with the reason recorded for decisions about the
 * account) and the notifications the member received.
 *
 * Never exported: the password hash, remember-me token, two-factor secret and recovery codes, API
 * token hashes and device push tokens (only their names and dates), internal ids, and other members' data. Entries the member made on someone else's record only
 * say what happened and when (no changed values, no reason); who changed or approved the member's own
 * account is reduced to `you`, `another_member` or `system` (an entry written by an administrator signed
 * in as the member counts as `another_member`). Only the notifications about the member's
 * own account keep their text; the others (an administrator's "awaiting approval" entry names another
 * member) are reduced to their type and dates.
 */
class ExportPersonalData
{
    public const string FORMAT = 'asr-personal-data/1';

    /**
     * Notifications whose text concerns only the member's own account: approval, and rejection with the
     * reason given (a rejected account can be reactivated later).
     *
     * @var list<class-string>
     */
    private const array NOTIFICATIONS_WITH_CONTENT = [
        TeacherAccountApproved::class,
        TeacherAccountRejected::class,
    ];

    /**
     * Attributes removed from activity log changes, whatever the log options say.
     *
     * @var list<string>
     */
    private const array SECRET_ATTRIBUTES = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    /**
     * Everything is read for the member whatever the institution view (unscoped look-ups, limited to the member's own
     * records): the right of access covers the whole account, including entries tagged with no institution.
     *
     * @return array{meta: array<string, mixed>, account: array<string, mixed>, institution: array<string, mixed>|null, profile: array<string, mixed>|null, causes: list<array<string, mixed>>, roles: list<string>, organizations: list<array<string, mixed>>, partner_application: array<string, mixed>|null, consents: array<string, mixed>, activity: list<array<string, mixed>>, notifications: list<array<string, mixed>>, contact_messages: list<array<string, mixed>>, newsletter_subscriptions: list<array<string, mixed>>, testimonials: list<array<string, mixed>>, community: array<string, mixed>, messaging: array<string, mixed>, announcements: array<string, mixed>, events: array<string, mixed>, volunteering: array<string, mixed>, projects: array<string, mixed>, incubator: array<string, mixed>}
     */
    public function handle(User $user): array
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): array => $this->export($user));
    }

    /**
     * @return array{meta: array<string, mixed>, account: array<string, mixed>, institution: array<string, mixed>|null, profile: array<string, mixed>|null, causes: list<array<string, mixed>>, roles: list<string>, organizations: list<array<string, mixed>>, partner_application: array<string, mixed>|null, consents: array<string, mixed>, activity: list<array<string, mixed>>, notifications: list<array<string, mixed>>, contact_messages: list<array<string, mixed>>, newsletter_subscriptions: list<array<string, mixed>>, testimonials: list<array<string, mixed>>, community: array<string, mixed>, messaging: array<string, mixed>, announcements: array<string, mixed>, events: array<string, mixed>, volunteering: array<string, mixed>, projects: array<string, mixed>, incubator: array<string, mixed>}
     */
    private function export(User $user): array
    {
        $user->loadMissing(['institution', 'profile.faculty', 'profile.department', 'causes', 'roles', 'media', 'organizations']);

        return [
            'meta' => [
                'format' => self::FORMAT,
                'exported_at' => now()->toIso8601String(),
                'platform' => __('asr.name'),
                'notice' => __('privacy.export.file_notice'),
            ],
            'account' => $this->account($user),
            'institution' => $this->institution($user),
            'profile' => $this->profile($user),
            'causes' => $this->causes($user),
            'roles' => $user->getRoleNames()->values()->all(),
            'organizations' => $this->organizations($user),
            'partner_application' => $this->partnerApplication($user),
            'consents' => [
                'privacy_policy_accepted_at' => $this->date($user->privacy_consent_at),
                'terms_accepted_at' => $this->date($user->terms_accepted_at),
                'consent_version' => $user->consent_version,
                'current_version' => (string) config('asr.privacy.consent_version'),
            ],
            'activity' => $this->activity($user),
            'notifications' => $this->notifications($user),
            'contact_messages' => $this->contactMessages($user),
            'newsletter_subscriptions' => $this->newsletterSubscriptions($user),
            'testimonials' => $this->testimonials($user),
            'community' => app(CommunityEraser::class)->exportMember($user),
            'messaging' => app(MessagingEraser::class)->exportMember($user),
            'announcements' => app(AnnouncementEraser::class)->exportMember($user),
            'events' => app(EventEraser::class)->exportMember($user),
            'volunteering' => app(VolunteeringEraser::class)->exportMember($user),
            'projects' => app(ProjectEraser::class)->exportMember($user),
            'incubator' => app(IncubatorEraser::class)->exportMember($user),
            'talents' => app(TalentEraser::class)->export($user),
            'recognition' => app(RecognitionEraser::class)->export($user),
            'certificates' => app(CertificateEraser::class)->export($user),
            'devices' => $this->devices($user),
            'api_tokens' => $this->apiTokens($user),
        ];
    }

    /**
     * Devices registered through the mobile API (Phase 9 contract §10): never the push token itself.
     *
     * @return list<array<string, mixed>>
     */
    private function devices(User $user): array
    {
        return $user->devices()->oldest('id')->get()
            ->map(fn (Device $device): array => [
                'platform' => $device->platform->value,
                'name' => $device->name,
                'created_at' => $this->date($device->created_at),
                'last_seen_at' => $this->date($device->last_seen_at),
            ])
            ->values()
            ->all();
    }

    /**
     * Mobile API access tokens (Phase 9 contract §10): their name and dates, never the token hash or abilities.
     *
     * @return list<array<string, mixed>>
     */
    private function apiTokens(User $user): array
    {
        return $user->tokens()->oldest('id')->get()
            ->map(fn (PersonalAccessToken $token): array => [
                'name' => $token->name,
                'created_at' => $this->date($token->created_at),
                'last_used_at' => $this->date($token->last_used_at),
                'expires_at' => $this->date($token->expires_at),
            ])
            ->values()
            ->all();
    }

    /**
     * Messages the member sent through the public contact form while signed in, or with the account's e-mail address
     * (Phase 3 contract §8.5). Who handled them and the internal note are administrators' data and stay out.
     *
     * @return list<array<string, mixed>>
     */
    private function contactMessages(User $user): array
    {
        $email = Str::lower((string) $user->email);

        return ContactMessage::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('user_id', $user->getKey())
                ->when($email !== '', fn (Builder $byEmail): Builder => $byEmail->orWhereRaw('lower(email) = ?', [$email])))
            ->orderBy('id')
            ->get()
            ->map(fn (ContactMessage $message): array => [
                'sent_at' => $this->date($message->created_at),
                'category' => $message->category->value,
                'name' => $message->name,
                'email' => $message->email,
                'phone' => $message->phone,
                'organization' => $message->organization,
                'subject' => $message->subject,
                'message' => $message->message,
                'locale' => $message->locale->value,
                'status' => $message->status->value,
                'consent_version' => $message->consent_version,
                'consented_at' => $this->date($message->consented_at),
            ])
            ->values()
            ->all();
    }

    /**
     * Every newsletter address linked to the account or equal to its current e-mail address, oldest first: one row per
     * mailbox, so a member who subscribed under an earlier account address has several. Same predicate as the purge
     * (PurgeDeletedAccount), so the right of access covers everything the right to erasure deletes.
     *
     * @return list<array<string, mixed>>
     */
    private function newsletterSubscriptions(User $user): array
    {
        $email = Str::lower((string) $user->email);

        return NewsletterSubscriber::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('user_id', $user->getKey())
                ->when($email !== '', fn (Builder $byEmail): Builder => $byEmail->orWhere('email', $email)))
            ->orderBy('id')
            ->get()
            ->map(fn (NewsletterSubscriber $subscriber): array => [
                'email' => $subscriber->email,
                'locale' => $subscriber->locale->value,
                'status' => $subscriber->status->value,
                'consent_version' => $subscriber->consent_version,
                'consented_at' => $this->date($subscriber->consented_at),
                'confirmed_at' => $this->date($subscriber->confirmed_at),
            ])
            ->values()
            ->all();
    }

    /**
     * The member's testimonials: the quote as recorded in each language, the publication status and the consent
     * record (the consent document itself is a file kept by the programme).
     *
     * @return list<array<string, mixed>>
     */
    private function testimonials(User $user): array
    {
        return Testimonial::withTrashed()
            ->where('user_id', $user->getKey())
            ->orderBy('id')
            ->get()
            ->map(fn (Testimonial $testimonial): array => [
                'quote' => $testimonial->getTranslations('quote'),
                'author_name' => $testimonial->getTranslations('author_name'),
                'audience' => $testimonial->audience->value,
                'status' => $testimonial->status->value,
                'consent_given_at' => $this->date($testimonial->consent_given_at),
                'consent_photo' => $testimonial->consent_photo,
                'consent_video' => $testimonial->consent_video,
                'approved_at' => $this->date($testimonial->approved_at),
                'created_at' => $this->date($testimonial->created_at),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function account(User $user): array
    {
        $avatar = $user->getFirstMedia(User::AVATAR_COLLECTION);

        return [
            'uuid' => $user->uuid,
            'name' => $user->name,
            'name_ar' => $user->name_ar,
            'email' => $user->email,
            'email_verified_at' => $this->date($user->email_verified_at),
            'status' => $user->status->value,
            'status_reason' => $user->status_reason,
            'status_changed_at' => $this->date($user->status_changed_at),
            'approved_at' => $this->date($user->approved_at),
            'locale' => $user->locale->value,
            'two_factor_enabled' => EnsureTwoFactorIsConfigured::hasConfirmedTwoFactor($user),
            'avatar' => $avatar === null ? null : [
                'file_name' => $avatar->file_name,
                'mime_type' => $avatar->mime_type,
                'size_bytes' => (int) $avatar->size,
                'uploaded_at' => $this->date($avatar->created_at),
            ],
            'created_at' => $this->date($user->created_at),
            'updated_at' => $this->date($user->updated_at),
            'last_login_at' => $this->date($user->last_login_at),
            'onboarded_at' => $this->date($user->onboarded_at),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function profile(User $user): ?array
    {
        $profile = $user->profile;

        if ($profile === null) {
            return null;
        }

        return [
            'member_type' => $profile->member_type->value,
            'level' => $profile->level?->value,
            'student_id' => $profile->student_id,
            'employee_id' => $profile->employee_id,
            'faculty' => $profile->faculty === null ? null : [
                'code' => $profile->faculty->code,
                'name' => (string) $profile->faculty->name,
            ],
            'department' => $profile->department === null ? null : [
                'code' => $profile->department->code,
                'name' => (string) $profile->department->name,
            ],
            'phone' => $profile->phone,
            'bio' => $profile->bio,
            'skills' => $profile->skills ?? [],
            'visibility' => $profile->visibility->value,
            'graduation_year' => $profile->graduation_year,
            'graduated_at' => $this->date($profile->graduated_at),
            'updated_at' => $this->date($profile->updated_at),
        ];
    }

    /**
     * The institution the member belongs to (null for national administrators and partners).
     *
     * @return array<string, mixed>|null
     */
    private function institution(User $user): ?array
    {
        $institution = $user->institution;

        if ($institution === null) {
            return null;
        }

        return [
            'code' => $institution->code,
            'name' => (string) $institution->name,
        ];
    }

    /**
     * The partner organisations the member belongs to, with the member's role in each.
     *
     * @return list<array<string, mixed>>
     */
    private function organizations(User $user): array
    {
        return $user->organizations
            ->sortBy(fn (Organization $organization): int => (int) $organization->getKey())
            ->map(function (Organization $organization): array {
                $membership = $organization->getRelation('pivot');

                return [
                    'name' => (string) $organization->name,
                    'type' => $organization->type->value,
                    'role' => $membership?->getAttribute('role'),
                    'member_since' => $this->date($membership?->getAttribute('created_at')),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The "Become a partner" application that created the member's partner account, if any: what the applicant sent
     * and what became of it (the reviewer is not named; the reason is kept for a rejection).
     *
     * @return array<string, mixed>|null
     */
    private function partnerApplication(User $user): ?array
    {
        $application = PartnerApplication::withTrashed()
            ->where('user_id', $user->getKey())
            ->latest('id')
            ->first();

        if ($application === null) {
            return null;
        }

        return [
            'status' => $application->status->value,
            'organization_name' => $application->organization_name,
            'organization_type' => $application->organization_type->value,
            'website' => $application->website,
            'city' => $application->city,
            'contact_name' => $application->contact_name,
            'contact_name_ar' => $application->contact_name_ar,
            'contact_role' => $application->contact_role,
            'contact_email' => $application->contact_email,
            'contact_phone' => $application->contact_phone,
            'interests' => $application->interests->map(fn (PartnershipInterest $interest): string => $interest->value)->values()->all(),
            'message' => $application->message,
            'locale' => $application->locale,
            'privacy_consent_at' => $this->date($application->privacy_consent_at),
            'terms_accepted_at' => $this->date($application->terms_accepted_at),
            'consent_version' => $application->consent_version,
            'submitted_at' => $this->date($application->created_at),
            'reviewed_at' => $this->date($application->reviewed_at),
            'decision_note' => $application->decision_note,
            'contact_anonymised_at' => $this->date($application->contact_anonymised_at),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function causes(User $user): array
    {
        return $user->causes
            ->sortBy(fn (Cause $cause): array => [$cause->sort_order, $cause->getKey()])
            ->map(fn (Cause $cause): array => [
                'slug' => $cause->slug,
                'name' => (string) $cause->name,
                'sdg_number' => $cause->sdg_number,
                'selected_at' => $this->date($cause->getRelation('pivot')?->getAttribute('created_at')),
            ])
            ->values()
            ->all();
    }

    /**
     * Entries about the member keep their changes (without secrets) and, of their properties, only the
     * reason recorded for an account decision (rejected, suspended, reactivated): never the whole bag.
     *
     * @return list<array<string, mixed>>
     */
    private function activity(User $user): array
    {
        $morphClass = $user->getMorphClass();
        $userId = $user->getKey();

        return Activity::query()
            ->where(function (Builder $query) use ($morphClass, $userId): void {
                $query
                    ->where(fn (Builder $subject): Builder => $subject->where('subject_type', $morphClass)->where('subject_id', $userId))
                    ->orWhere(fn (Builder $causer): Builder => $causer->where('causer_type', $morphClass)->where('causer_id', $userId));
            })
            ->orderBy('id')
            ->get()
            ->map(function (Activity $activity) use ($morphClass, $userId): array {
                $isAboutMember = $activity->subject_type === $morphClass && (int) $activity->subject_id === (int) $userId;
                $isByMember = $activity->causer_type === $morphClass
                    && (int) $activity->causer_id === (int) $userId
                    && blank($activity->getProperty(AdministrationServiceProvider::IMPERSONATOR_PROPERTY));

                return [
                    'date' => $this->date($activity->created_at),
                    'log' => $activity->log_name,
                    'event' => $activity->event,
                    'description' => $activity->description,
                    'about' => $isAboutMember
                        ? 'your_account'
                        : (filled($activity->subject_type) ? Str::snake(class_basename((string) $activity->subject_type)) : null),
                    'performed_by' => match (true) {
                        $isByMember => 'you',
                        filled($activity->causer_type) => 'another_member',
                        default => 'system',
                    },
                    'changes' => $isAboutMember ? $this->withoutSecrets($activity->attribute_changes?->toArray() ?? []) : null,
                    'reason' => $isAboutMember ? $this->nonEmptyString($activity->getProperty('reason')) : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The notifications the member received, oldest first, read or not.
     *
     * @return list<array<string, mixed>>
     */
    private function notifications(User $user): array
    {
        return $user->notifications()
            ->reorder('created_at')
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                $keepsContent = in_array($notification->type, self::NOTIFICATIONS_WITH_CONTENT, true);

                return [
                    'type' => Str::snake(class_basename($notification->type)),
                    'received_at' => $this->date($notification->created_at),
                    'read_at' => $this->date($notification->read_at),
                    'title' => $keepsContent ? $this->nonEmptyString(data_get($notification->data, 'title')) : null,
                    'body' => $keepsContent ? $this->nonEmptyString(data_get($notification->data, 'body')) : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<mixed>  $changes  Activity log changes, e.g. {"attributes": {...}, "old": {...}}
     * @return array<mixed>
     */
    private function withoutSecrets(array $changes): array
    {
        return array_map(
            fn (mixed $values): mixed => is_array($values) ? Arr::except($values, self::SECRET_ATTRIBUTES) : $values,
            Arr::except($changes, self::SECRET_ATTRIBUTES),
        );
    }

    private function nonEmptyString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function date(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->toIso8601String();
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value)->toIso8601String();
        }

        return null;
    }
}
