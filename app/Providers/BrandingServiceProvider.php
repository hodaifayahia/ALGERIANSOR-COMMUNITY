<?php

namespace App\Providers;

use App\Support\Brand\AccessibleButtonComponent;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Support\View\Components\ButtonComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

/**
 * Branding and theme (owned by B1). The panel visuals themselves are applied by
 * App\Filament\Concerns\AppliesAsrBranding in each panel provider.
 */
class BrandingServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Solid buttons keep WCAG AA text contrast with the brand palettes (see AccessibleButtonComponent).
        $this->app->bind(ButtonComponent::class, AccessibleButtonComponent::class);

        // Signing out of a panel leads to the public home page: there is no Filament sign-in page to return to.
        $this->app->bind(LogoutResponse::class, static fn (): LogoutResponse => new class implements LogoutResponse
        {
            /**
             * @param  Request  $request
             */
            public function toResponse($request): RedirectResponse
            {
                return redirect()->to(url('/'));
            }
        });
    }
}
