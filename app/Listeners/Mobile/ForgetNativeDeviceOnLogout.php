<?php

namespace App\Listeners\Mobile;

use App\Http\Controllers\Mobile\NativeDeviceController;
use App\Models\Device;
use App\Models\User;
use Illuminate\Auth\Events\Logout;

/**
 * Signing out of the web session (Fortify or a panel) removes the device the Android app registered on that session
 * (Phase 10 contract §6.1, ADR-126): the phone stops receiving pushes for a member who left it.
 *
 * The guard fires Logout before the session is invalidated, so the session key is still readable here.
 */
class ForgetNativeDeviceOnLogout
{
    public function handle(Logout $event): void
    {
        $request = request();

        if (! $request->hasSession()) {
            return;
        }

        $uuid = $request->session()->pull(NativeDeviceController::SESSION_KEY);

        if (! is_string($uuid) || ! $event->user instanceof User) {
            return;
        }

        Device::query()
            ->where('uuid', $uuid)
            ->where('user_id', $event->user->getKey())
            ->delete();
    }
}
