<?php

namespace App\Notifications\Community;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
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

/**
 * Someone commented on the recipient's post (Phase 4 contract §9). Database channel only, queued after commit, in the
 * recipient's language; sent only while the recipient can still see the comment. The payload carries
 * `viewData.actor_uuid` so the account purge erases it with the actor.
 */
#[DeleteWhenMissingModels]
class NewCommentOnPost extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Comment $comment,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->is($this->actor)) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->comment),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
        $post = $this->post();

        $notification = FilamentNotification::make()
            ->title(__('comments.notifications.new_comment.title', ['name' => e($this->actor->display_name)]))
            ->body(__('comments.notifications.new_comment.body', [
                'title' => e($post === null ? '' : self::postTitle($post)),
                'space' => e((string) $post?->space?->name),
            ]))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->comment->uuid,
            ]);

        $url = $post !== null ? app(CommunityUrls::class)->post($post, $notifiable, $this->comment) : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('comments.notifications.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification->getDatabaseMessage();
    }

    /**
     * The post's title, or the start of its text for discussions.
     */
    public static function postTitle(Post $post): string
    {
        return filled($post->title) ? (string) $post->title : $post->excerpt(60);
    }

    private function post(): ?Post
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): ?Post {
            $post = $this->comment->post;
            $post?->loadMissing('space');

            return $post;
        });
    }
}
