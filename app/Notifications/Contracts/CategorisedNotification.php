<?php

namespace App\Notifications\Contracts;

use App\Enums\NotificationCategory;

/**
 * A member notification with a category (ADR P56-G): the category decides whether it is also e-mailed
 * (NotificationPreferences) and is stored in `data.viewData.category` for the notification centre filter.
 */
interface CategorisedNotification
{
    public static function category(): NotificationCategory;
}
