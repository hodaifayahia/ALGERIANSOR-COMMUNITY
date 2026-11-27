<?php

namespace App\Providers;

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\AppRelease;
use App\Models\Cause;
use App\Models\ContactMessage;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FaqItem;
use App\Models\Institution;
use App\Models\MediaMention;
use App\Models\NewsletterSubscriber;
use App\Models\Organization;
use App\Models\PageSection;
use App\Models\PartnerApplication;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserProfile;
use App\Policies\ActivityPolicy;
use App\Policies\AppReleasePolicy;
use App\Policies\CausePolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\FacultyPolicy;
use App\Policies\FaqItemPolicy;
use App\Policies\InstitutionPolicy;
use App\Policies\MediaMentionPolicy;
use App\Policies\NewsletterSubscriberPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PageSectionPolicy;
use App\Policies\PartnerApplicationPolicy;
use App\Policies\PublicPagePolicy;
use App\Policies\RolePolicy;
use App\Policies\SiteImagePolicy;
use App\Policies\TeamMemberPolicy;
use App\Policies\TestimonialPolicy;
use App\Policies\UserPolicy;
use App\Policies\UserProfilePolicy;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Carbon\Carbon;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Translatable\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();
        $this->configurePasswords();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->protectSystemRoles();
        $this->configureLocalization();
        $this->configureDestructiveCommands();
    }

    /**
     * Strict Eloquent outside production: lazy loading and silently discarded attributes throw.
     */
    protected function configureModels(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }

    /**
     * Password::defaults(): at least 10 characters with letters, mixed case and numbers;
     * breached-password check (Have I Been Pwned range API) in production only.
     */
    protected function configurePasswords(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(10)->letters()->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /**
     * Explicit policy map (vendor models included). There is no Gate::before bypass:
     * administrators hold every permission explicitly and policy business rules apply to them too.
     */
    protected function configureAuthorization(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(UserProfile::class, UserProfilePolicy::class);
        Gate::policy(Faculty::class, FacultyPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Cause::class, CausePolicy::class);
        Gate::policy(RoleModel::class, RolePolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Institution::class, InstitutionPolicy::class);
        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(PartnerApplication::class, PartnerApplicationPolicy::class);
        Gate::policy(PublicPage::class, PublicPagePolicy::class);
        Gate::policy(PageSection::class, PageSectionPolicy::class);
        Gate::policy(SiteImage::class, SiteImagePolicy::class);
        Gate::policy(FaqItem::class, FaqItemPolicy::class);
        Gate::policy(Testimonial::class, TestimonialPolicy::class);
        Gate::policy(TeamMember::class, TeamMemberPolicy::class);
        Gate::policy(MediaMention::class, MediaMentionPolicy::class);
        Gate::policy(AppRelease::class, AppReleasePolicy::class);
        Gate::policy(ContactMessage::class, ContactMessagePolicy::class);
        Gate::policy(NewsletterSubscriber::class, NewsletterSubscriberPolicy::class);
    }

    /**
     * Loose abuse limit on every request of the public partner form (contract D16). The per-success limits
     * (per IP and per e-mail) are counted by the form's controller after a successful submission.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('partner-application', fn (Request $request): Limit => Limit::perHour(
            (int) config('asr.partners.request_limit_per_hour'),
        )->by('partner-application|'.$request->ip()));
    }

    /**
     * System roles are matched by name everywhere (hasRole(), panel access, registration, the seeder),
     * so their name and guard never change, whoever saves them; Shield's role editor still edits their
     * permissions. The error is keyed `data.name` so the editor shows it under the name field
     * (EditRecord::save() rolls the transaction back and Livewire turns it into a form error).
     */
    protected function protectSystemRoles(): void
    {
        RoleModel::updating(function (RoleModel $role): void {
            if (Role::tryFrom((string) $role->getOriginal('name')) !== null && $role->isDirty(['name', 'guard_name'])) {
                throw ValidationException::withMessages([
                    'data.name' => __('asr.roles.system_role_locked'),
                ]);
            }
        });
    }

    /**
     * Request-independent locale defaults. Translatable content (faculty names, causes…) falls back to
     * Arabic, then to any filled translation; interface strings fall back to `app.fallback_locale` (en).
     * Carbon starts in the default locale's Carbon locale (ar → ar_DZ, Algerian month names);
     * the SetLocale middleware adjusts both per request. Carbon's own LocaleUpdated listener only knows
     * the bare language code, so a second listener, registered after it, re-applies the regional Carbon
     * locale after every App::setLocale(). Livewire component updates, notifications sent in the member's
     * language, exports and queue workers then keep the Algerian month names.
     */
    protected function configureLocalization(): void
    {
        $this->app->make(Translatable::class)->fallback(
            fallbackLocale: Locale::Ar->value,
            fallbackAny: true,
        );

        Carbon::setLocale(Locale::default()->carbonLocale());
        Number::useLocale(Locale::default()->numberLocale());

        Event::listen(LocaleUpdated::class, function (LocaleUpdated $event): void {
            $locale = Locale::tryFrom($event->locale);

            if ($locale !== null) {
                Carbon::setLocale($locale->carbonLocale());
                Number::useLocale($locale->numberLocale());
            }
        });

        // Filament's numeric columns and entries otherwise format with `app.locale` (always Arabic, whatever the
        // member's language) and the server's ICU default digits: use the number locale of the current language.
        Table::configureUsing(fn (Table $table): Table => $table->defaultNumberLocale(fn (): string => Number::defaultLocale()));
        Schema::configureUsing(fn (Schema $schema): Schema => $schema->defaultNumberLocale(fn (): string => Number::defaultLocale()));
    }

    /**
     * Refuse `migrate:fresh`, `db:wipe`, `shield:setup`, `shield:generate`… in production.
     */
    protected function configureDestructiveCommands(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
        FilamentShield::prohibitDestructiveCommands($this->app->isProduction());
    }
}
