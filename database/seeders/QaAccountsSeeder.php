<?php

namespace Database\Seeders;

use App\Enums\AcademicLevel;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Laravel\Fortify\Fortify;

/**
 * Extra fixed accounts for quality assurance (docs/qa/ACCOUNTS.md), seeded in the `qa` environment only, after the
 * demo accounts: a student at each end of the levels (L1, M2), a national admin whose two-factor secret is known so
 * end-to-end tests can compute codes, and a pending partner application. Skips the accounts that already exist.
 * Password: DemoUserSeeder::PASSWORD.
 */
class QaAccountsSeeder extends Seeder
{
    public const string ENVIRONMENT = 'qa';

    /**
     * Base32 TOTP secret of the `admin_2fa` account. QA only: it is public in the repository.
     */
    public const string TWO_FACTOR_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * Recovery codes of the `admin_2fa` account.
     *
     * @var list<string>
     */
    public const array RECOVERY_CODES = [
        'qa-recovery-code-01', 'qa-recovery-code-02', 'qa-recovery-code-03', 'qa-recovery-code-04',
        'qa-recovery-code-05', 'qa-recovery-code-06', 'qa-recovery-code-07', 'qa-recovery-code-08',
    ];

    /**
     * @var array{student_l1: string, student_m2: string, admin_2fa: string, pending_partner: string}
     */
    public const array ACCOUNTS = [
        'student_l1' => 'qa.student.l1@univ-ghardaia.dz',
        'student_m2' => 'qa.student.m2@univ-ghardaia.dz',
        'admin_2fa' => 'qa.admin@univ-ghardaia.dz',
        'pending_partner' => 'qa.pending.partner@example.com',
    ];

    public function run(): void
    {
        if (! app()->environment(self::ENVIRONMENT)) {
            $this->command?->warn('QaAccountsSeeder skipped: QA accounts are only seeded in the qa environment.');

            return;
        }

        if (! $this->exists(self::ACCOUNTS['student_l1'])) {
            User::factory()->student(['level' => AcademicLevel::L1])->create([
                'email' => self::ACCOUNTS['student_l1'],
                'name' => 'QA Student L1',
                'name_ar' => 'طالب اختبار ل1',
            ]);
        }

        if (! $this->exists(self::ACCOUNTS['student_m2'])) {
            User::factory()->student(['level' => AcademicLevel::M2])->create([
                'email' => self::ACCOUNTS['student_m2'],
                'name' => 'QA Student M2',
                'name_ar' => 'طالب اختبار م2',
            ]);
        }

        if (! $this->exists(self::ACCOUNTS['admin_2fa'])) {
            User::factory()->admin()->create([
                'email' => self::ACCOUNTS['admin_2fa'],
                'name' => 'QA Admin',
                'name_ar' => 'مشرف الاختبار',
                'two_factor_secret' => Fortify::currentEncrypter()->encrypt(self::TWO_FACTOR_SECRET),
                'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt((string) json_encode(self::RECOVERY_CODES)),
                'two_factor_confirmed_at' => now(),
            ]);
        }

        if (! PartnerApplication::query()->where('contact_email', self::ACCOUNTS['pending_partner'])->exists()) {
            PartnerApplication::factory()->create([
                'contact_email' => self::ACCOUNTS['pending_partner'],
                'organization_name' => 'QA Pending Partner',
                'contact_name' => 'QA Pending Partner',
            ]);
        }
    }

    private function exists(string $email): bool
    {
        return User::withoutInstitutionScope()->withTrashed()->where('email', $email)->exists();
    }
}
