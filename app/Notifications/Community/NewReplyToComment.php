<?php

namespace App\Notifications\Community;

use App\Enums\NotificationCategory;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Community\CommunityUrls;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Someone replied to the recipient's comment (Phase 4 contract §9). Database (+ mail by preference), queued after commit, in the
 * recipient's language; sent only while the recipient can still see the reply. The payload carries
 * `viewData.actor_uuid` so the account purge erases it with the actor.
 */
#[DeleteWhenMissingModels]
class NewReplyToComment extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(
        public Comment $reply,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Community;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->is($this->actor)) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->reply),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        $post = $this->post();

        $notification = FilamentNotification::make()
            ->title(__('comments.notifications.new_reply.title', ['name' => e($this->actor->display_name)]))
            ->body(__('comments.notifications.new_reply.body', [
                'title' => e($post === null ? '' : NewCommentOnPost::postTitle($post)),
                'space' => e((string) $post?->space?->name),
            ]))
            ->icon(Heroicon::OutlinedChatBubbleOvalLeft)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->reply->uuid,
            ]);

        $url = $post !== null ? app(CommunityUrls::class)->post($post, $notifiable, $this->reply) : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('comments.notifications.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }

    private function post(): ?Post
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): ?Post {
            $post = $this->reply->post;
            $post?->loadMissing('space');

            return $post;
        });
    }
}
