<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\StoreNativeDeviceRequest;
use App\Http\Resources\V1\DeviceResource;
use App\Models\Device;
use App\Models\User;
use App\Support\Api\DeviceRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Web-session device registration for the Android app's WebView (Phase 10 contract §6.1, ADR-126).
 *
 * `store` registers the FCM token on the signed-in member (201 new, 200 existing token re-bound, never with an access
 * token) and remembers the device in the session so logging out removes it; `destroy` removes that session device
 * and always answers 204 (idempotent).
 */
class NativeDeviceController extends Controller
{
    public const string SESSION_KEY = 'asr.native_device';

    public function store(StoreNativeDeviceRequest $request, DeviceRegistry $registry): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $device = $registry->register(
            $user,
            $request->token(),
            $request->platform(),
            $request->deviceName() ?? 'ASR Android',
            null,
        );

        $request->session()->put(self::SESSION_KEY, $device->uuid);

        return DeviceResource::make($device)
            ->response()
            ->setStatusCode($device->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }

    public function destroy(Request $request, DeviceRegistry $registry): Response
    {
        /** @var User $user */
        $user = $request->user();
        $uuid = $request->session()->pull(self::SESSION_KEY);

        if (is_string($uuid)) {
            $device = Device::query()->where('uuid', $uuid)->first();

            if ($device instanceof Device && $user->can('delete', $device)) {
                $registry->remove($user, $device);
            }
        }

        return response()->noContent();
    }
}
