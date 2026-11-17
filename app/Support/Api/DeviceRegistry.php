<?php

namespace App\Support\Api;

use App\Enums\DevicePlatform;
use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Devices registered through the mobile API (Phase 9 contract §6.3, ADR P9-H): one row per FCM token. Registering a
 * token that already exists re-binds it to the caller and to the current access token (the device changed hands or
 * signed in again); each member keeps at most `asr.api.devices_max` devices, the least recently seen are dropped.
 * `wasRecentlyCreated` tells a new row from an existing one.
 */
final class DeviceRegistry
{
    public function register(User $user, string $token, DevicePlatform $platform, ?string $name, ?int $accessTokenId): Device
    {
        return DB::transaction(function () use ($user, $token, $platform, $name, $accessTokenId): Device {
            $attributes = [
                'user_id' => $user->getKey(),
                'personal_access_token_id' => $accessTokenId,
                'platform' => $platform,
                'name' => $name,
                'last_seen_at' => now(),
            ];

            $device = Device::query()->where('token', $token)->lockForUpdate()->first();

            if ($device instanceof Device) {
                $device->fill($attributes)->save();
            } else {
                $device = Device::query()->create([...$attributes, 'token' => $token]);
            }

            $this->enforceLimit($user, $device);

            return $device;
        });
    }

    public function remove(User $user, Device $device): void
    {
        Device::query()
            ->whereKey($device->getKey())
            ->where('user_id', $user->getKey())
            ->delete();
    }

    /**
     * Keeps the member's most recently seen devices (the one just registered always stays).
     */
    private function enforceLimit(User $user, Device $current): void
    {
        $max = max(1, (int) config('asr.api.devices_max', 10));

        $keep = Device::query()
            ->where('user_id', $user->getKey())
            ->whereKeyNot($current->getKey())
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->limit($max - 1)
            ->pluck('id')
            ->push($current->getKey());

        Device::query()
            ->where('user_id', $user->getKey())
            ->whereNotIn('id', $keep->all())
            ->delete();
    }
}
