<?php

namespace App\Support\Notifications;

use App\Enums\NotificationCategory;
use App\Models\NotificationPreference;
use App\Models\User;

/**
 * E-mail preferences per notification category (ADR P56-G). In-app (database) delivery is always on; e-mail follows
 * the member's choice, else the category's default; account e-mails are locked on. Only active members with a
 * verified address receive e-mail.
 */
final class NotificationPreferences
{
    public function wantsMail(User $user, NotificationCategory $category): bool
    {
        if (! $user->isActive() || $user->email_verified_at === null) {
            return false;
        }

        if ($category->mailLocked()) {
            return true;
        }

        return $this->all($user)[$category->value];
    }

    /**
     * Stores the member's choice (ignored for a locked category).
     */
    public function set(User $user, NotificationCategory $category, bool $mail): void
    {
        if ($category->mailLocked()) {
            return;
        }

        NotificationPreference::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'category' => $category->value],
            ['mail' => $mail],
        );
    }

    /**
     * Category value => e-mail on, every category (locked ones always true).
     *
     * @return array<string, bool>
     */
    public function all(User $user): array
    {
        $stored = NotificationPreference::query()
            ->where('user_id', $user->getKey())
            ->pluck('mail', 'category')
            ->all();

        $preferences = [];

        foreach (NotificationCategory::cases() as $category) {
            $preferences[$category->value] = $category->mailLocked()
                || (array_key_exists($category->value, $stored) ? (bool) $stored[$category->value] : $category->mailDefault());
        }

        return $preferences;
    }
}
