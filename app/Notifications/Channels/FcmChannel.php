<?php

namespace App\Notifications\Channels;

use App\Models\Device;
use App\Models\User;
use App\Support\Push\FcmClient;
use App\Support\Push\PushMessage;
use Illuminate\Notifications\Notification;

/**
 * Push channel sending a notification's `toFcm()` message to the member's own devices (Phase 10 contract §6.4,
 * ADR-127/128). Devices are not institution-scoped: a member is reached on his phones whatever the current
 * institution. Failures are handled (and logged) by FcmClient, never thrown.
 */
class FcmChannel
{
    public function __construct(private readonly FcmClient $client) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toFcm') || ! $this->client->enabled()) {
            return;
        }

        $message = $notification->toFcm($notifiable);

        if (! $message instanceof PushMessage) {
            return;
        }

        foreach ($notifiable->devices()->get() as $device) {
            /** @var Device $device */
            $this->client->send($device, $message);
        }
    }
}
