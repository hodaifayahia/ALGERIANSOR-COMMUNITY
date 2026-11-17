<?php

namespace App\Models;

use App\Enums\DevicePlatform;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * A device registered through the mobile API for future push messages (Phase 9 contract §3-4, ADR P9-H): one row per
 * FCM registration token, bound to the member and to the access token that registered it (deleting the token deletes
 * the device). Personal data, not institution-scoped; the token is never returned by the API or exported.
 *
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property int|null $personal_access_token_id
 * @property DevicePlatform $platform
 * @property string $token
 * @property string|null $name
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read PersonalAccessToken|null $accessToken
 */
#[Fillable(['user_id', 'personal_access_token_id', 'platform', 'token', 'name', 'last_seen_at'])]
#[Hidden(['token'])]
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory;

    use HasPublicUuid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'personal_access_token_id' => 'integer',
            'platform' => DevicePlatform::class,
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<PersonalAccessToken, $this>
     */
    public function accessToken(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'personal_access_token_id');
    }
}
