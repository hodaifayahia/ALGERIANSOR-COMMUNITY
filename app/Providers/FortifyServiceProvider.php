<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\RegistrationRules;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\PanelLogoutResponse;
use App\Http\Responses\RegisterResponse;
use App\Http\Responses\TwoFactorLoginResponse;
use App\Http\Responses\VerifyEmailResponse;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Settings\GeneralSettings;
use Closure;
use Database\Seeders\Support\SeedData;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as PanelLogoutResponseContract;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Fortify wiring of the single sign-in (`/login`, Inertia pages in resources/js/pages/auth):
 *
 * - views: the Inertia pages, with the reference data the registration wizard needs;
 * - authentication: suspended, rejected and deleted accounts are refused with a translated message
 *   (only once the password is right, so the message reveals nothing to strangers);
 * - responses: every member is sent to User::homeUrl() (verification notice, pending page or panel), and signing out clears the Inertia browser history;
 * - rate limits: login, two-factor challenge, registration, password reset link requests and password confirmation;
 * - mails: localized, RTL-aware verification and password reset e-mails.
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Request attribute holding the member authenticated by authenticate(): Fortify runs the authentication
     * callback twice per sign-in (two-factor check, then the actual login).
     */
    private const string AUTHENTICATED_MEMBER = 'asr.authenticated_member';

    /**
     * Sign-in attempts accepted per minute from one network address, whatever the account (password spraying cap).
     */
    public const int LOGIN_ATTEMPTS_PER_ADDRESS = 100;

    /**
     * Minimum duration of a failed credentials check, so response times do not reveal registered e-mails.
     */
    private const int AUTHENTICATION_TIMEBOX_MICROSECONDS = 200_000;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, TwoFactorLoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        $this->app->singleton(VerifyEmailResponseContract::class, VerifyEmailResponse::class);
        $this->app->bind(PanelLogoutResponseContract::class, PanelLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::authenticateUsing(fn (Request $request): ?User => $this->authenticate($request));

        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureMails();
    }

    /**
     * Valid credentials of an account that may sign in (pending accounts may, to verify their e-mail and see the
     * pending page). Wrong credentials return null (Fortify's generic error and login throttling).
     *
     * @throws ValidationException when the password is right but the account is suspended, rejected or deleted
     */
    protected function authenticate(Request $request): ?User
    {
        $authenticated = $request->attributes->get(self::AUTHENTICATED_MEMBER);

        if ($authenticated instanceof User) {
            return $authenticated;
        }

        $user = (new Timebox)->call(function (Timebox $timebox) use ($request): ?User {
            $email = Str::lower(trim((string) $request->input(Fortify::username())));
            $password = (string) $request->input('password');

            $user = $email === '' ? null : User::withTrashed()->where('email', $email)->first();

            if ($user === null || ! Hash::check($password, $user->getAuthPassword())) {
                return null;
            }

            $timebox->returnEarly();

            if ($user->trashed()) {
                throw ValidationException::withMessages([Fortify::username() => __('account.login.unavailable')]);
            }

            if (! $user->status->canSignIn()) {
                throw ValidationException::withMessages([
                    Fortify::username() => __($user->status === AccountStatus::Rejected ? 'account.login.rejected' : 'account.login.suspended'),
                ]);
            }

            return $user;
        }, self::AUTHENTICATION_TIMEBOX_MICROSECONDS);

        if ($user instanceof User) {
            $request->attributes->set(self::AUTHENTICATED_MEMBER, $user);
        }

        return $user;
    }

    /**
     * The Inertia pages of resources/js/pages/auth.
     */
    protected function configureViews(): void
    {
        Fortify::loginView(fn (): InertiaResponse => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()) && $this->registrationIsOpen(),
        ]));

        Fortify::registerView(fn (Request $request): InertiaResponse => Inertia::render(
            'auth/Register',
            $this->registrationProps($request),
        ));

        Fortify::requestPasswordResetLinkView(fn (): InertiaResponse => Inertia::render('auth/ForgotPassword'));

        Fortify::resetPasswordView(fn (Request $request): InertiaResponse => Inertia::render('auth/ResetPassword', [
            'email' => (string) $request->query('email', ''),
            'token' => (string) $request->route('token'),
        ]));

        Fortify::verifyEmailView(function (Request $request): InertiaResponse {
            $user = $request->user();
            $supportEmail = GeneralSettings::valueOrDefault('contact_email');

            return Inertia::render('auth/VerifyEmail', [
                'email' => $user instanceof User ? $user->email : null,
                'awaitingApproval' => $user instanceof User && $user->isPending(),
                'supportEmail' => is_string($supportEmail) && $supportEmail !== '' ? $supportEmail : null,
            ]);
        });

        Fortify::twoFactorChallengeView(fn (): InertiaResponse => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn (): InertiaResponse => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Reference data of the registration wizard, in the current locale (translatable names fall back to Arabic).
     *
     * Registration happens in one institution (ADR-043): `institutions` lists the active institutions that accept
     * registrations (with their e-mail domains, so the form preselects the institution owning the typed address, and
     * their approval switches); faculties carry their `institution` and causes theirs (null for shared causes), so the
     * form only offers those of the chosen institution. Every query is unscoped and limited to the open institutions
     * explicitly: the page shows the same data whoever opens it.
     *
     * @return array<string, mixed>
     */
    protected function registrationProps(Request $request): array
    {
        $institutions = CreateNewUser::registrationIsOpen() ? RegistrationRules::openInstitutions() : new EloquentCollection;
        $institutionIds = $institutions->modelKeys();

        return [
            'registration' => [
                'open' => $institutions->isNotEmpty(),
                'max_causes' => (int) config('asr.registration.max_causes', 8),
                'max_skills' => (int) config('asr.registration.max_skills', 10),
            ],
            'institutions' => $institutions
                ->map(fn (Institution $institution): array => [
                    'value' => $institution->id,
                    'label' => (string) $institution->name,
                    'email_domains' => $institution->normalizedEmailDomains(),
                    'restricted' => $institution->restrict_email_domains,
                    'teachers_require_approval' => $institution->teachers_require_approval,
                    'staff_require_approval' => $institution->staff_require_approval,
                ])
                ->values()
                ->all(),
            'faculties' => Faculty::withoutInstitutionScope()
                ->whereIn('institution_id', $institutionIds)
                ->active()
                ->ordered()
                ->with(['departments' => fn ($query) => $query->withoutGlobalScope(InstitutionScope::class)->active()->ordered()])
                ->get()
                ->map(fn (Faculty $faculty): array => [
                    'id' => $faculty->id,
                    'institution' => $faculty->institution_id,
                    'name' => $faculty->name,
                    'short_name' => $faculty->short_name,
                    'departments' => $faculty->departments
                        ->map(fn (Department $department): array => ['id' => $department->id, 'name' => $department->name])
                        ->values()
                        ->all(),
                ])
                ->all(),
            'causes' => Cause::withoutInstitutionScope()
                ->where(fn ($query) => $query->whereNull('institution_id')->orWhereIn('institution_id', $institutionIds))
                ->active()
                ->ordered()
                ->get()
                ->map(fn (Cause $cause): array => [
                    'id' => $cause->id,
                    'institution' => $cause->institution_id,
                    'name' => $cause->name,
                    'short_name' => $cause->short_name,
                    'description' => $cause->description,
                    'color' => $cause->color,
                    'sdg_number' => $cause->sdg_number,
                ])
                ->all(),
            'memberTypes' => array_map(fn (MemberType $type): array => [
                'value' => $type->value,
                'label' => $type->getLabel(),
            ], MemberType::registrable()),
            'levels' => array_map(fn (AcademicLevel $level): array => [
                'value' => $level->value,
                'label' => $level->getLabel(),
            ], AcademicLevel::cases()),
            'skillSuggestions' => $this->skillSuggestions(),
            'initialMemberType' => ($initial = MemberType::tryFrom((string) $request->query('type', ''))) !== null && $initial->isRegistrable()
                ? $initial->value
                : null,
            'legal' => [
                'privacy_url' => route('privacy'),
                'terms_url' => route('terms'),
            ],
        ];
    }

    protected function registrationIsOpen(): bool
    {
        return CreateNewUser::registrationIsOpen();
    }

    /**
     * Curated skill labels (database/data/skills.json, written in Arabic) offered as suggestions in Arabic.
     *
     * @return list<string>
     */
    protected function skillSuggestions(): array
    {
        if (app()->getLocale() !== Locale::Ar->value) {
            return [];
        }

        try {
            $skills = SeedData::load('skills.json')['skills'] ?? [];
        } catch (Throwable) {
            return [];
        }

        return is_array($skills) ? array_values(array_filter($skills, 'is_string')) : [];
    }

    /**
     * Named limiters. Fortify applies `login` and `two-factor` to its routes; `registration`, `password-reset-link`
     * and `password-confirmation` are added to Fortify's registration, reset link and password confirmation routes
     * here. A throttled form goes back with a translated validation error on the field it shows (the recovery code
     * field in the challenge's recovery mode, like Fortify's own wrong-code response) instead of a bare 429 page.
     *
     * Password confirmation is keyed by account (its route requires a signed-in member), so changing network does
     * not reset the count: a confirmed password unlocks the two-factor secrets (Fortify's `password.confirm` routes).
     *
     * Sign-in has two limits: five attempts per minute per account and address, and a wider cap per address so one
     * address cannot try a common password on many accounts. The cap stays generous: a campus network may put many
     * students behind one public address at the start of a class.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)
                ->by(Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip()))
                ->response($this->throttledResponse(Fortify::username(), 'account.throttle.login')),
            Limit::perMinute(self::LOGIN_ATTEMPTS_PER_ADDRESS)
                ->by('login-address|'.$request->ip())
                ->response($this->throttledResponse(Fortify::username(), 'account.throttle.login')),
        ]);

        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('two-factor|'.($request->session()->get('login.id') ?? $request->ip()))
            ->response($this->throttledResponse(
                $request->filled('recovery_code') ? 'recovery_code' : 'code',
                'account.throttle.two_factor',
            )));

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('registration|'.$request->ip())
            ->response($this->throttledResponse('email', 'account.throttle.registration')));

        RateLimiter::for('password-reset-link', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('password-reset-link|'.$request->ip())
            ->response($this->throttledResponse('email', 'account.throttle.password_reset')));

        RateLimiter::for('password-confirmation', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('password-confirmation|'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response($this->throttledResponse('password', 'account.throttle.password_confirmation')));

        $this->throttleRoute('register.store', 'registration');
        $this->throttleRoute('password.email', 'password-reset-link');
        $this->throttleRoute('password.confirm.store', 'password-confirmation');
    }

    /**
     * @return Closure(Request, array<string, mixed>): Response
     */
    protected function throttledResponse(string $field, string $messageKey): Closure
    {
        return function (Request $request, array $headers) use ($field, $messageKey): Response {
            $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));
            $message = __($messageKey, ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]);

            if ($request->wantsJson()) {
                return new JsonResponse(['message' => $message, 'errors' => [$field => [$message]]], 429, $headers);
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'code', 'recovery_code']))
                ->withErrors([$field => $message])
                ->withHeaders($headers);
        };
    }

    /**
     * Adds `throttle:<limiter>` to one of Fortify's routes (Fortify does not throttle them itself). Runs once every
     * route is registered; a cached route table already contains the middleware.
     */
    protected function throttleRoute(string $routeName, string $limiter): void
    {
        $this->app->booted(function () use ($routeName, $limiter): void {
            $middleware = "throttle:{$limiter}";

            foreach (Route::getRoutes()->getRoutes() as $route) {
                if ($route->getName() === $routeName && ! in_array($middleware, (array) $route->getAction('middleware'), true)) {
                    $route->middleware($middleware);
                }
            }
        });
    }

    /**
     * Verification and password reset e-mails in the recipient's language (User::preferredLocale()), rendered
     * with the published RTL-aware mail layout (resources/views/vendor/mail). The callbacks set on Laravel's
     * notifications also apply to the queued subclasses the User model sends (App\Notifications\Auth\QueuedVerifyEmail
     * and QueuedResetPassword), so the queue worker renders the same e-mails. Filament's VerifyEmailChange extends
     * VerifyEmail and is sent on demand to the new address (an AnonymousNotifiable), so the verification callback
     * also writes the e-mail change confirmation.
     */
    protected function configureMails(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $site = GeneralSettings::translatedOrDefault('site_name');
            $expiry = __('account.mail.verify.expiry', ['count' => (int) config('auth.verification.expire', 60)]);

            if (! $notifiable instanceof User) {
                return (new MailMessage)
                    ->subject(__('account.mail.email_change.subject', ['site' => $site]))
                    ->greeting(__('account.mail.email_change.greeting'))
                    ->line(__('account.mail.email_change.intro'))
                    ->action(__('account.mail.email_change.action'), $url)
                    ->line($expiry)
                    ->line(__('account.mail.email_change.ignore'))
                    ->salutation(__('account.mail.salutation', ['site' => $site]));
            }

            return (new MailMessage)
                ->subject(__('account.mail.verify.subject', ['site' => $site]))
                ->greeting(__('account.mail.greeting', ['name' => $notifiable->display_name]))
                ->line(__('account.mail.verify.intro'))
                ->action(__('account.mail.verify.action'), $url)
                ->line($expiry)
                ->line(__('account.mail.verify.ignore'))
                ->salutation(__('account.mail.salutation', ['site' => $site]));
        });

        ResetPassword::toMailUsing(function (User $notifiable, string $token): MailMessage {
            $site = GeneralSettings::translatedOrDefault('site_name');
            $broker = (string) config('auth.defaults.passwords', 'users');
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject(__('account.mail.reset.subject', ['site' => $site]))
                ->greeting(__('account.mail.greeting', ['name' => $notifiable->display_name]))
                ->line(__('account.mail.reset.intro'))
                ->action(__('account.mail.reset.action'), $url)
                ->line(__('account.mail.reset.expiry', ['count' => (int) config("auth.passwords.{$broker}.expire", 60)]))
                ->line(__('account.mail.reset.ignore'))
                ->salutation(__('account.mail.salutation', ['site' => $site]));
        });
    }
}
