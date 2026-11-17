<?php

namespace App\Support\Api;

use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Personal access tokens of the mobile API (Phase 9 contract §6.3, ADR P9-G): bearer tokens named after the device,
 * ability `mobile`, expiring after `asr.api.token_ttl_days`. Sign-in follows the web rules: e-mail matched in lower
 * case, the same message for an unknown address and a wrong password (inside a timebox), the panel access rule
 * (active, verified e-mail) and, when the account has confirmed two-factor authentication, a valid TOTP code or a
 * recovery code (consumed). Revoking a token deletes the devices bound to it.
 */
final class ApiTokenIssuer
{
    public const string ABILITY = 'mobile';

    /**
     * Minimum duration of a credentials check, so an unknown e-mail answers as slowly as a wrong password.
     */
    private const int TIMEBOX_MICROSECONDS = 250_000;

    public function __construct(private readonly TwoFactorAuthenticationProvider $twoFactor) {}

    /**
     * @throws ValidationException `email` (auth.failed) or `code` (two-factor code required or invalid)
     * @throws AuthorizationException the account is not active or its e-mail address is not verified
     */
    public function issue(string $email, string $password, string $deviceName, ?string $code, ?string $recoveryCode): NewAccessToken
    {
        $user = (new Timebox)->call(function (Timebox $timebox) use ($email, $password): ?User {
            $address = Str::lower(trim($email));
            $user = $address === '' ? null : User::withTrashed()
                ->withoutGlobalScope(InstitutionScope::class)
                ->where('email', $address)
                ->first();

            if ($user === null || ! Hash::check($password, $user->getAuthPassword())) {
                return null;
            }

            $timebox->returnEarly();

            return $user;
        }, self::TIMEBOX_MICROSECONDS);

        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->isActive() || ! $user->hasVerifiedEmail()) {
            throw new AuthorizationException(__('api.inactive'));
        }

        $this->ensureSecondFactor($user, $code, $recoveryCode);

        $days = (int) config('asr.api.token_ttl_days', 90);

        return $user->createToken($deviceName, [self::ABILITY], now()->addDays($days));
    }

    /**
     * Revokes the token of the current request and the devices it registered.
     */
    public function revokeCurrent(User $user): void
    {
        $token = $user->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return;
        }

        DB::transaction(function () use ($user, $token): void {
            $user->devices()->where('personal_access_token_id', $token->getKey())->delete();
            $token->delete();
        });
    }

    /**
     * Revokes every token of the member (password reset or change, account purge) and every device, including those
     * the Android app registered on a web session (Phase 10 ADR-126).
     */
    public function revokeAll(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->devices()->delete();
            $user->tokens()->delete();
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureSecondFactor(User $user, ?string $code, ?string $recoveryCode): void
    {
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return;
        }

        if ($code === null && $recoveryCode === null) {
            throw ValidationException::withMessages(['code' => __('api.two_factor_required')]);
        }

        if ($code !== null) {
            $secret = Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret);

            if ($this->twoFactor->verify($secret, $code)) {
                return;
            }

            throw ValidationException::withMessages(['code' => __('api.two_factor_invalid')]);
        }

        $match = collect($user->recoveryCodes())
            ->first(fn (mixed $stored): bool => is_string($stored) && hash_equals($stored, (string) $recoveryCode));

        if (! is_string($match)) {
            throw ValidationException::withMessages(['recovery_code' => __('api.two_factor_invalid')]);
        }

        $user->replaceRecoveryCode($match);
    }
}
