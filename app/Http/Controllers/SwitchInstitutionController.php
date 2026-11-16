<?php

namespace App\Http\Controllers;

use App\Http\Requests\Institutions\SwitchInstitutionRequest;
use App\Support\Institutions\CurrentInstitution;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;

/**
 * `POST /institution/switch` (`institution.switch`, contract §7.1): the institution switcher of national
 * administrators. Stores the chosen institution id, or `all`, in CurrentInstitution::SESSION_KEY; the next request
 * resolves the view from it (national mode for one institution: reads filtered, writes not fenced, D18).
 */
class SwitchInstitutionController extends Controller
{
    public function __invoke(SwitchInstitutionRequest $request, CurrentInstitution $currentInstitution): RedirectResponse
    {
        $institution = $request->institution();

        $request->session()->put(
            CurrentInstitution::SESSION_KEY,
            $institution !== null ? (int) $institution->getKey() : CurrentInstitution::ALL,
        );

        $currentInstitution->forget();

        Notification::make()
            ->title($institution !== null
                ? __('institutions.switcher.switched', ['institution' => $institution->name])
                : __('institutions.switcher.switched_all'))
            ->success()
            ->send();

        return redirect()->to($request->adminRedirectUrl());
    }
}
