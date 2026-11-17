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
 * The recipient's comment was chosen as the best answer of a question (Phase 4 contract §9, ADR P4-J). Database
 * channel only, queued after commit, in the recipient's language; sent only while the comment is still the best
 * answer and visible to the recipient. The payload carries `viewData.actor_uuid` so the account purge erases it with
 * the actor.
 */
#[DeleteWhenMissingModels]
class BestAnswerChosen extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(
        public Comment $comment,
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
        if (! $notifiable instanceof User || $notifiable->is($this->actor) || ! $this->comment->isBestAnswer()) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->comment),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        $post = $this->post();

        $notification = FilamentNotification::make()
            ->title(__('comments.notifications.best_answer.title', ['name' => e($this->actor->display_name)]))
            ->body(__('comments.notifications.best_answer.body', [
                'title' => e($post === null ? '' : NewCommentOnPost::postTitle($post)),
                'space' => e((string) $post?->space?->name),
            ]))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->success()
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

        return $notification;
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
