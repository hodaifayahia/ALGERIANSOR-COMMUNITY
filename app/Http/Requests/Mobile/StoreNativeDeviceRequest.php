<?php

namespace App\Http\Requests\Mobile;

use App\Enums\DevicePlatform;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST /native/devices` (Phase 10 contract §6.1, ADR-126): the FCM registration token the Android app's WebView
 * obtained, registered on the web session. Only the `android` platform is accepted; re-registering an existing token
 * re-binds it (DeviceRegistry), so there is no unique rule here.
 */
class StoreNativeDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('create', Device::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'string', Rule::enum(DevicePlatform::class)->only([DevicePlatform::Android])],
            'name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function token(): string
    {
        return $this->string('token')->trim()->toString();
    }

    public function platform(): DevicePlatform
    {
        return DevicePlatform::from($this->string('platform')->toString());
    }

    public function deviceName(): ?string
    {
        $name = $this->string('name')->trim()->toString();

        return $name === '' ? null : $name;
    }
}
