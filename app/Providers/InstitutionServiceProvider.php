<?php

namespace App\Providers;

use App\Models\Export;
use App\Models\Scopes\InstitutionScope;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Exports\Models\Export as BaseExport;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

/**
 * The institution layer (ADR-041): the scoped CurrentInstitution, the user look-ups that bypass the scope (D19) and
 * the events after which the institution view is resolved again.
 */
class InstitutionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentInstitution::class);

        // Filament resolves app(Export::class): the bound model resolves the export's user in every institution mode.
        $this->app->bind(BaseExport::class, Export::class);
    }

    public function boot(): void
    {
        $this->registerUserProvider();
        $this->registerListeners();
    }

    /**
     * `asr-eloquent` (config/auth.php): the Eloquent provider without the institution scope, so sessions, remember
     * tokens, credentials and leaving an impersonation resolve users of every institution and national admins.
     */
    protected function registerUserProvider(): void
    {
        Auth::provider('asr-eloquent', function (Application $app, array $config): EloquentUserProvider {
            return (new EloquentUserProvider($app['hash'], $config['model']))
                ->withQuery(fn (Builder $query) => $query->withoutGlobalScope(InstitutionScope::class));
        });
    }

    /**
     * Who is signed in changed (or is being impersonated): resolve the institution view again.
     */
    protected function registerListeners(): void
    {
        $forget = static function (): void {
            CurrentInstitution::instance()->forget();
        };

        Event::listen(Login::class, $forget);
        Event::listen(Logout::class, $forget);
        Event::listen(EnterImpersonation::class, $forget);
        Event::listen(LeaveImpersonation::class, $forget);
    }
}
