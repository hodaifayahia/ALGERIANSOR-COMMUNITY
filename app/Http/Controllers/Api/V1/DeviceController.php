<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDeviceRequest;
use App\Http\Resources\V1\DeviceResource;
use App\Models\Device;
use App\Models\User;
use App\Support\Api\DeviceRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * `POST /api/v1/devices` and `DELETE /api/v1/devices/{device}` (Phase 9 contract §8.3, ADR P9-H): registers an FCM
 * token for the signed-in member (201 new, 200 existing token re-bound) and removes one of their devices (another
 * member's device answers 404, never 403).
 */
class DeviceController extends Controller
{
    public function store(StoreDeviceRequest $request, DeviceRegistry $registry): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $accessToken = $user->currentAccessToken();

        $device = $registry->register(
            $user,
            $request->token(),
            $request->platform(),
            $request->deviceName(),
            $accessToken instanceof PersonalAccessToken ? (int) $accessToken->getKey() : null,
        );

        return DeviceResource::make($device)
            ->response()
            ->setStatusCode($device->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }

    public function destroy(Request $request, Device $device, DeviceRegistry $registry): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('delete', $device), Response::HTTP_NOT_FOUND, __('api.not_found'));

        $registry->remove($user, $device);

        return response()->noContent();
    }
}
