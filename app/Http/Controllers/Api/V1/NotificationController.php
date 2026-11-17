<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\NotificationResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;

/**
 * `GET /api/v1/notifications` and `POST /api/v1/notifications/{id}/read` (Phase 9 contract §8.3): the signed-in
 * member's database notifications, newest first (`?unread=1` for unread only, `per_page` clamped to
 * `asr.api.notifications_max_per_page`) with `meta.unread_count`, and marking one as read (another member's answers
 * 404).
 */
class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $default = (int) config('asr.api.notifications_per_page', 20);
        $max = (int) config('asr.api.notifications_max_per_page', 50);
        $perPage = min(max($request->integer('per_page', $default), 1), $max);

        $notifications = $user->notifications()
            ->when($request->boolean('unread'), fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return NotificationResource::collection($notifications)->additional([
            'meta' => ['unread_count' => $user->unreadNotifications()->count()],
        ]);
    }

    public function read(Request $request, string $id): NotificationResource
    {
        /** @var User $user */
        $user = $request->user();

        $notification = $user->notifications()->whereKey($id)->first();

        abort_unless($notification instanceof DatabaseNotification, Response::HTTP_NOT_FOUND, __('api.not_found'));

        $notification->markAsRead();

        return NotificationResource::make($notification);
    }
}
