<?php

namespace App\Http\Requests\Institutions;

use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * `POST /institution/switch` (contract §7.1): a national administrator picks the institution the admin panel shows,
 * or every institution (`all`). Anyone else gets 403.
 *
 * The target is the uuid of an existing institution, looked up without scopes on purpose: the choice must be
 * possible from any current view, including inactive institutions (D15 only closes their registrations).
 *
 * The way back is always a page of the admin panel on this site: never a foreign Referer (no open redirect).
 */
class SwitchInstitutionRequest extends FormRequest
{
    private ?Institution $institution = null;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->canAccessAllInstitutions();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'institution' => [
                'required',
                'string',
                'max:36',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === CurrentInstitution::ALL) {
                        return;
                    }

                    $this->institution = is_string($value) && Str::isUuid($value)
                        ? Institution::withoutGlobalScopes()->where('uuid', $value)->first()
                        : null;

                    if ($this->institution === null) {
                        $fail(__('institutions.switcher.invalid'));
                    }
                },
            ],
        ];
    }

    /**
     * The chosen institution, or null for every institution.
     */
    public function institution(): ?Institution
    {
        return $this->institution;
    }

    /**
     * The admin page to return to: the Referer (else the session's previous URL) when it is a page of the admin
     * panel on this site, the admin home otherwise. A record page goes back to its resource list instead, since the
     * record may not belong to the newly chosen institution.
     */
    public function adminRedirectUrl(): string
    {
        $adminPath = '/'.trim((string) Filament::getPanel('admin')->getPath(), '/');
        $adminHome = url($adminPath);
        $origin = $this->getSchemeAndHttpHost();

        $candidates = [
            $this->headers->get('referer'),
            $this->hasSession() ? $this->session()->previousUrl() : null,
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || ! Str::startsWith($candidate, $origin.'/')) {
                continue;
            }

            $path = '/'.ltrim((string) parse_url($candidate, PHP_URL_PATH), '/');

            if ($path !== $adminPath && ! Str::startsWith($path, $adminPath.'/')) {
                continue;
            }

            return $this->withoutRecord($candidate) ?? $adminHome;
        }

        return $adminHome;
    }

    /**
     * Failed validation (an unknown or forged institution) goes back to the safe admin URL with a notification:
     * the topbar has no room for an inline error.
     */
    protected function failedValidation(Validator $validator): void
    {
        Notification::make()
            ->title(__('institutions.switcher.invalid'))
            ->danger()
            ->send();

        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        return $this->adminRedirectUrl();
    }

    /**
     * The URL itself, or its resource list when it is a record page (route parameter `record`); null when the URL
     * matches no admin route.
     */
    private function withoutRecord(string $url): ?string
    {
        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (HttpException) {
            return null;
        }

        if (! array_key_exists('record', $route->parameters())) {
            return $url;
        }

        $routeName = (string) $route->getName();
        $indexRoute = Str::beforeLast($routeName, '.').'.index';

        if ($routeName === '' || ! Route::has($indexRoute)) {
            return null;
        }

        try {
            return route($indexRoute);
        } catch (UrlGenerationException) {
            return null;
        }
    }
}
