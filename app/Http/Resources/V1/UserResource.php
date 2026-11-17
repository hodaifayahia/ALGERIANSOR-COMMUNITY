<?php

namespace App\Http\Resources\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in member for the mobile API (Phase 9 contract §8.3): public identifiers only, no phone, no internal ids.
 * Load `roles`, `institution` and `media` before serialising.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;
        $role = $user->primaryRole();
        $institution = $user->institution;

        return [
            'uuid' => $user->uuid,
            'name' => $user->name,
            'name_ar' => $user->name_ar,
            'email' => $user->email,
            'locale' => $user->locale->value,
            'role' => $role === null ? null : [
                'value' => $role->value,
                'label' => $role->getLabel(),
            ],
            'institution' => $institution === null ? null : [
                'uuid' => $institution->uuid,
                'name' => $institution->name,
            ],
            'avatar_url' => $user->getFilamentAvatarUrl(),
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }
}
