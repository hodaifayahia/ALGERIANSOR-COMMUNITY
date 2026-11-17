<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DevicePlatform;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST /api/v1/devices` (Phase 9 contract §8.3, ADR P9-H): an FCM registration token, its platform and an optional
 * name. Registering a token that already exists re-binds it (DeviceRegistry), so there is no unique rule here.
 */
class StoreDeviceRequest extends FormRequest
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
            'platform' => ['required', 'string', Rule::enum(DevicePlatform::class)],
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
