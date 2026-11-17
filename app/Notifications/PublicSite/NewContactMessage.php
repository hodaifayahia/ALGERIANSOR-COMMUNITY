<?php

namespace App\Notifications\PublicSite;

use App\Enums\NotificationCategory;
use App\Filament\Admin\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Bell entry of the admin panel sent to the members who may read contact messages (`ViewAny:ContactMessage`) when
 * the public contact form receives one (Phase 3 contract §8.1). Database channel only, in each recipient's own
 * language, after the store commits.
 *
 * Minimal data: the sender's name and the topic; the message itself stays in the admin inbox. The entry keeps the
 * message's UUID (`viewData.contact_message_uuid`) so the retention command and the account purge erase it with the
 * message.
 */
class NewContactMessage extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public const string UUID_KEY = 'contact_message_uuid';

    /**
     * A message erased before the queue runs leaves nothing to announce.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public ContactMessage $message)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Administration;
    }

    /**
     * Filament's database notification format, shown in the admin panel's notification drawer.
     *
     * The drawer renders the body as sanitised HTML, which keeps links, images and inline styles, and the translator
     * does not escape replacements: the name typed by an anonymous visitor is escaped here so it always shows as text.
     */
    public function toFilament(object $notifiable): FilamentNotification
    {
        return FilamentNotification::make()
            ->title(__('engagement.notifications.new_contact.title'))
            ->body(__('engagement.notifications.new_contact.body', [
                'name' => e($this->message->name),
                'category' => e($this->message->category->getLabel()),
            ]))
            ->icon(Heroicon::OutlinedEnvelope)
            ->info()
            ->actions([
                Action::make('open')
                    ->label(__('engagement.notifications.new_contact.action'))
                    ->url(ContactMessageResource::getUrl('view', ['record' => $this->message], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->viewData([self::UUID_KEY => $this->message->uuid]);
    }
}
