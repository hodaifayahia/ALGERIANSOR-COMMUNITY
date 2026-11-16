<?php

namespace Tests\Feature\Integration\Support;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

/**
 * Helpers shared by the cross-module journeys of tests/Feature/Integration (static, so they cannot
 * collide with the global helper functions of the other test files).
 */
final class Journey
{
    public const string PASSWORD = 'Ghardaia2026Asr';

    /**
     * A valid registration of the public form (student by default); override fields per journey.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function registration(Department $department, array $overrides = []): array
    {
        return array_merge([
            'name_ar' => 'أمينة بن عيسى',
            'name' => 'Amina Benaissa',
            'email' => 'amina.benaissa@univ-ghardaia.dz',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'institution_id' => $department->institution_id,
            'member_type' => 'student',
            'faculty_id' => $department->faculty_id,
            'department_id' => $department->id,
            'level' => 'l2',
            'student_id' => '202447001234',
            'phone' => '+213 661 23 45 67',
            'causes' => [],
            'skills' => ['التصميم الجرافيكي'],
            'privacy_consent' => true,
            'terms' => true,
        ], $overrides);
    }

    /**
     * The signed link of the verification e-mail (the URL Laravel's VerifyEmail notification builds).
     */
    public static function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);
    }

    /**
     * Sign the current member out of the session guard (the registration routes are for guests only).
     */
    public static function signOut(): void
    {
        auth()->guard('web')->logout();
    }

    /**
     * The current code of the member's authenticator app.
     */
    public static function totp(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret));
    }
}
