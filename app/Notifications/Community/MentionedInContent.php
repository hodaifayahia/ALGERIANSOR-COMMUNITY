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
 * A member was mentioned in a post or a comment (Phase 4 contract §9). Database channel only, queued after commit,
 * in the recipient's language. Sent only if the recipient can still see the content when the job runs; the payload
 * carries `viewData.actor_uuid` so the account purge erases it with the actor.
 */
#[DeleteWhenMissingModels]
class MentionedInContent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Post|Comment $content,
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

    /**
     * Re-checked when the queued job runs: the recipient must still be able to see the content.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->is($this->actor)) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->content),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
        $post = $this->post();
        $space = $post?->space;
        $title = $post === null ? '' : (filled($post->title) ? (string) $post->title : $post->excerpt(60));

        $notification = FilamentNotification::make()
            ->title(__('community.notifications.mentioned.title', ['name' => e($this->actor->display_name)]))
            ->body(__($this->content instanceof Comment ? 'community.notifications.mentioned.body_comment' : 'community.notifications.mentioned.body_post', [
                'title' => e($title),
                'space' => e((string) $space?->name),
            ]))
            ->icon(Heroicon::OutlinedAtSymbol)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->content->uuid,
            ]);

        $url = $post !== null
            ? app(CommunityUrls::class)->post($post, $notifiable, $this->content instanceof Comment ? $this->content : null)
            : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('community.notifications.mentioned.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification->getDatabaseMessage();
    }

    private function post(): ?Post
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): ?Post {
            $post = $this->content instanceof Comment ? $this->content->post : $this->content;
            $post?->loadMissing('space');

            return $post;
        });
    }
}
