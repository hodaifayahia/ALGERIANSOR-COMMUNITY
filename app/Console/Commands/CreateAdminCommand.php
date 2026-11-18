<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the first platform administrator on a fresh production install, where no account is seeded
 * (docs/DEPLOYMENT.md §4, deploy.md). The administrator is national (no institution) and must set up
 * two-factor authentication at the first sign-in to /admin.
 */
#[Signature('asr:create-admin {--name= : Full name} {--name-ar= : Full name in Arabic (defaults to --name)}{--email= : E-mail address} {--password= : Password (prompted when omitted)}')]
#[Description('Create a platform administrator account (first production install)')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $name = (string) ($this->option('name') ?? $this->ask('Full name'));
        $nameAr = (string) ($this->option('name-ar') ?? ($this->option('name') !== null ? $name : $this->ask('Full name in Arabic', $name)));
        $email = mb_strtolower(trim((string) ($this->option('email') ?? $this->ask('E-mail address'))));
        $password = (string) ($this->option('password') ?? $this->secret('Password (at least 12 characters)'));

        $validator = Validator::make(
            ['name' => $name, 'name_ar' => $nameAr, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'name_ar' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $nameAr, $email, $password): User {
            $now = now();

            $user = User::query()->forceCreate([
                'institution_id' => null,
                'name' => $name,
                'name_ar' => $nameAr,
                'email' => $email,
                'email_verified_at' => $now,
                'password' => Hash::make($password),
                'status' => AccountStatus::Active,
                'status_changed_at' => $now,
                'approved_at' => $now,
                'locale' => Locale::Ar,
                'onboarded_at' => $now,
                'privacy_consent_at' => $now,
                'terms_accepted_at' => $now,
                'consent_version' => config('asr.privacy.consent_version'),
            ]);

            $user->assignRole(Role::Admin->value);

            return $user;
        });

        $this->components->info(sprintf('Administrator %s created. Sign in at %s/admin and set up two-factor authentication.', $user->email, rtrim((string) config('app.url'), '/')));

        return self::SUCCESS;
    }
}
