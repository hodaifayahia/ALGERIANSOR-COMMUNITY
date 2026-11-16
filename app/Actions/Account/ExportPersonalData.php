<?php

namespace App\Actions\Account;

use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\Cause;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use App\Providers\AdministrationServiceProvider;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * "Download my data" (Law 18-07, right of access): everything the platform stores about a member, as
 * a JSON-ready array: account, profile, causes, roles, consents, the activity log entries about the
 * member or made by them (with the reason recorded for decisions about the account) and the
 * notifications the member received.
 *
 * Never exported: the password hash, remember-me token, two-factor secret and recovery codes, API
 * tokens, internal ids, and other members' data. Entries the member made on someone else's record only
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
     * @return array{meta: array<string, mixed>, account: array<string, mixed>, profile: array<string, mixed>|null, causes: list<array<string, mixed>>, roles: list<string>, consents: array<string, mixed>, activity: list<array<string, mixed>>, notifications: list<array<string, mixed>>}
     */
    public function handle(User $user): array
    {
        $user->loadMissing(['profile.faculty', 'profile.department', 'causes', 'roles', 'media']);

        return [
            'meta' => [
                'format' => self::FORMAT,
                'exported_at' => now()->toIso8601String(),
                'platform' => __('asr.name'),
                'notice' => __('privacy.export.file_notice'),
            ],
            'account' => $this->account($user),
            'profile' => $this->profile($user),
            'causes' => $this->causes($user),
            'roles' => $user->getRoleNames()->values()->all(),
            'consents' => [
                'privacy_policy_accepted_at' => $this->date($user->privacy_consent_at),
                'terms_accepted_at' => $this->date($user->terms_accepted_at),
                'consent_version' => $user->consent_version,
                'current_version' => (string) config('asr.privacy.consent_version'),
            ],
            'activity' => $this->activity($user),
            'notifications' => $this->notifications($user),
        ];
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
            'updated_at' => $this->date($profile->updated_at),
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
