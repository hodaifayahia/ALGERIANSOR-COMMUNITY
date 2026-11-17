<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `POST /api/v1/tokens` (Phase 9 contract §8.3, ADR P9-G): credentials, a device name for the token and, when the
 * account has confirmed two-factor authentication, a TOTP code or a recovery code. Open to guests (throttled by
 * `api-tokens`).
 */
class IssueTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:16'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function email(): string
    {
        return $this->string('email')->trim()->toString();
    }

    public function password(): string
    {
        return $this->string('password')->toString();
    }

    public function deviceName(): string
    {
        return $this->string('device_name')->trim()->toString();
    }

    public function code(): ?string
    {
        $code = $this->string('code')->trim()->toString();

        return $code === '' ? null : $code;
    }

    public function recoveryCode(): ?string
    {
        $recoveryCode = $this->string('recovery_code')->trim()->toString();

        return $recoveryCode === '' ? null : $recoveryCode;
    }
}
