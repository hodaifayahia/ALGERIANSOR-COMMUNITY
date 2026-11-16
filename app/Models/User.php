<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\Role;
use App\Models\Concerns\HasPublicUuid;
use App\Notifications\Auth\QueuedResetPassword;
use App\Notifications\Auth\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

/**
 * A platform member. Exactly one primary role (admin, teacher or student) plus the optional media_cell role.
 *
 * Eager-load `roles` (role helpers) and `media` (avatar) when listing many users.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name Full name in Latin script
 * @property string $name_ar Full name in Arabic script
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property AccountStatus $status
 * @property string|null $status_reason
 * @property Carbon|null $status_changed_at
 * @property Carbon|null $approved_at
 * @property int|null $approved_by
 * @property Locale $locale
 * @property Carbon|null $last_login_at
 * @property Carbon|null $onboarded_at
 * @property Carbon|null $privacy_consent_at
 * @property Carbon|null $terms_accepted_at
 * @property string|null $consent_version
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read string $display_name
 * @property-read string $initials
 * @property-read UserProfile|null $profile
 * @property-read User|null $approver
 */
#[Fillable([
    'name',
    'name_ar',
    'email',
    'password',
    'status',
    'status_reason',
    'status_changed_at',
    'approved_at',
    'approved_by',
    'locale',
    'last_login_at',
    'onboarded_at',
    'privacy_consent_at',
    'terms_accepted_at',
    'consent_version',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasLocalePreference, HasMedia, HasName, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPublicUuid, HasRoles, InteractsWithMedia, LogsActivity, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    public const string AVATAR_COLLECTION = 'avatar';

    /**
     * Mirrors the database defaults so unsaved models report them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'locale' => 'ar',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => AccountStatus::class,
            'status_changed_at' => 'datetime',
            'approved_at' => 'datetime',
            'locale' => Locale::class,
            'last_login_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'privacy_consent_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<UserProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Interests (SDG-style causes). The pivot only records `created_at`.
     *
     * @return BelongsToMany<Cause, $this>
     */
    public function causes(): BelongsToMany
    {
        return $this->belongsToMany(Cause::class)->withTimestamps(updatedAt: false);
    }

    /**
     * The administrator who approved the account.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', AccountStatus::Active->value);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', AccountStatus::Pending->value);
    }

    /**
     * Locale-aware name: the Arabic-script name when the app locale is Arabic, else the Latin-script name.
     *
     * @return Attribute<string, never>
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(function (): string {
            $arabic = trim((string) $this->name_ar);
            $latin = trim((string) $this->name);

            if (app()->getLocale() === Locale::Ar->value) {
                return $arabic !== '' ? $arabic : $latin;
            }

            return $latin !== '' ? $latin : $arabic;
        });
    }

    /**
     * Up to two initials of the display name. Arabic initials are separated by a zero-width
     * non-joiner so they render as isolated letters instead of a ligature.
     *
     * @return Attribute<string, never>
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function (): string {
            $words = preg_split('/\s+/u', trim($this->display_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            if ($words === []) {
                return '';
            }

            $first = mb_substr($words[0], 0, 1);
            $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

            if ($last !== '' && preg_match('/\p{Arabic}/u', $first.$last) === 1) {
                return $first."\u{200C}".$last;
            }

            return mb_strtoupper($first.$last);
        });
    }

    /**
     * The primary role (admin > teacher > student precedence), or null when the user has none.
     */
    public function primaryRole(): ?Role
    {
        $roleNames = $this->getRoleNames();

        foreach (Role::primary() as $role) {
            if ($roleNames->contains($role->value)) {
                return $role;
            }
        }

        return null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::Admin);
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(Role::Teacher);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Role::Student);
    }

    public function isMediaCell(): bool
    {
        return $this->hasRole(Role::MediaCell);
    }

    /**
     * The panel the user lands on: the primary role's panel, or the admin panel for media-cell-only users.
     */
    public function homePanelId(): ?string
    {
        return $this->primaryRole()?->panelId()
            ?? ($this->isMediaCell() ? Role::Admin->panelId() : null);
    }

    /**
     * Active = status active and not soft-deleted.
     */
    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active && ! $this->trashed();
    }

    public function isPending(): bool
    {
        return $this->status === AccountStatus::Pending;
    }

    /**
     * Teachers and students must finish the onboarding wizard once.
     */
    public function needsOnboarding(): bool
    {
        return $this->onboarded_at === null
            && in_array($this->primaryRole(), [Role::Teacher, Role::Student], true);
    }

    /**
     * Where to send the user after signing in.
     *
     * Blocked (suspended, rejected or deleted) → `/`; unverified → `verification.notice`;
     * pending → `account.pending`; otherwise the home panel URL. Each named route is used only when it is
     * registered (Fortify registers `verification.notice` only with email verification enabled), falling back to `/`.
     */
    public function homeUrl(): string
    {
        if ($this->trashed() || ! $this->status->canSignIn()) {
            return url('/');
        }

        if (! $this->hasVerifiedEmail()) {
            return Route::has('verification.notice') ? route('verification.notice') : url('/');
        }

        if ($this->isPending()) {
            return Route::has('account.pending') ? route('account.pending') : url('/');
        }

        $panelId = $this->homePanelId();
        $panelUrl = $panelId !== null ? Filament::getPanel($panelId)?->getUrl() : null;

        return filled($panelUrl) ? $panelUrl : url('/');
    }

    /**
     * Active, verified accounts only, and only the panel of their role:
     * admin ⇐ admin role, or media_cell role holding `Access:AdminPanel`; teacher ⇐ teacher; student ⇐ student.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->isActive() || ! $this->hasVerifiedEmail()) {
            return false;
        }

        return match ($panel->getId()) {
            Role::Admin->panelId() => $this->isAdmin()
                || ($this->isMediaCell() && $this->checkPermissionTo('Access:AdminPanel')),
            Role::Teacher->panelId() => $this->isTeacher(),
            Role::Student->panelId() => $this->isStudent(),
            default => false,
        };
    }

    public function getFilamentName(): string
    {
        return $this->display_name;
    }

    /**
     * The re-encoded 128×128 avatar thumbnail, or null (initials avatar) until one exists.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        $avatar = $this->getFirstMedia(self::AVATAR_COLLECTION);

        if ($avatar === null || ! $avatar->hasGeneratedConversion('thumb')) {
            return null;
        }

        return $avatar->getUrl('thumb');
    }

    public function preferredLocale(): ?string
    {
        return $this->locale?->value;
    }

    /**
     * The verification link is queued (QueuedVerifyEmail) instead of being mailed during the request.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    /**
     * The password reset link is queued, encrypted (QueuedResetPassword) instead of being mailed during the request.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] mixed $token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    /**
     * Used by stechstudio/filament-impersonate's Impersonate action.
     */
    public function canImpersonate(): bool
    {
        return $this->checkPermissionTo('Impersonate:User');
    }

    /**
     * Used by stechstudio/filament-impersonate's Impersonate action and UserPolicy::impersonate():
     * never an administrator; only active accounts with a verified e-mail address (an unverified member
     * lands on the verification notice, where the impersonation banner and its way back are not shown).
     */
    public function canBeImpersonated(): bool
    {
        return ! $this->isAdmin() && $this->isActive() && $this->hasVerifiedEmail();
    }

    /**
     * Whether the member has not accepted the current privacy policy and terms of use (`asr.privacy.consent_version`):
     * accounts created by an administrator have no consent yet, and a new version needs a new consent.
     */
    public function needsConsent(): bool
    {
        return $this->consent_version !== (string) config('asr.privacy.consent_version');
    }

    /**
     * Record the member's explicit consent to the current privacy policy and terms of use (Law 18-07).
     */
    public function recordConsent(): void
    {
        $this->forceFill([
            'privacy_consent_at' => now(),
            'terms_accepted_at' => now(),
            'consent_version' => (string) config('asr.privacy.consent_version'),
        ])->save();
    }

    /**
     * Approve a pending account (e.g. a teacher): status active, approval audit fields set.
     */
    public function approve(?User $approver = null): void
    {
        $this->forceFill([
            'status' => AccountStatus::Active,
            'status_reason' => null,
            'status_changed_at' => now(),
            'approved_at' => now(),
            'approved_by' => $approver?->getKey(),
        ])->save();
    }

    /**
     * Move the account to another status, recording why and when.
     */
    public function changeStatus(AccountStatus $status, ?string $reason = null): void
    {
        $this->forceFill([
            'status' => $status,
            'status_reason' => $reason,
            'status_changed_at' => now(),
        ])->save();
    }

    /**
     * The uploaded original stays on the private `local` disk (it may carry EXIF metadata such as GPS
     * coordinates); only the re-encoded WebP conversions are published on the `public` disk.
     * Display avatars with getUrl('thumb') / getUrl('preview'), never the original's URL.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::AVATAR_COLLECTION)
            ->singleFile()
            ->useDisk('local')
            ->storeConversionsOnDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Avatar conversions re-encode the image as WebP, which strips EXIF metadata. They run synchronously
     * so the cleaned thumbnail exists as soon as the upload is saved.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::AVATAR_COLLECTION)
            ->nonQueued()
            ->fit(Fit::Crop, 128, 128)
            ->format('webp');

        $this->addMediaConversion('preview')
            ->performOnCollections(self::AVATAR_COLLECTION)
            ->nonQueued()
            ->fit(Fit::Crop, 512, 512)
            ->format('webp');
    }

    /**
     * Audit trail: identity, status and locale changes only — never secrets.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'name_ar', 'email', 'status', 'locale'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
