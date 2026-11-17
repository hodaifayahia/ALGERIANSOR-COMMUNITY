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
 * A post or a comment was hidden automatically after reaching the report threshold (Phase 4 contract §9, §10, ADR
 * P4-H); sent to the space's owner and moderators so they review it. Database (+ mail by preference), queued after commit, in
 * the recipient's language, and only if the recipient can still see the item when the job runs. Nobody acted, so
 * `viewData.actor_uuid` is the author's UUID: the account purge then erases it with the author.
 */
#[DeleteWhenMissingModels]
class ContentAutoHidden extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(public Post|Comment $content)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Community;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->content),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        $post = CurrentInstitution::instance()->runUnrestricted(function (): ?Post {
            $post = $this->content instanceof Comment ? $this->content->post : $this->content;
            $post?->loadMissing('space');

            return $post;
        });
        $authorUuid = CurrentInstitution::instance()->runUnrestricted(fn (): ?string => $this->content->author?->uuid);

        $title = $post === null ? '' : (filled($post->title) ? (string) $post->title : $post->excerpt(60));
        $isComment = $this->content instanceof Comment;

        $notification = FilamentNotification::make()
            ->title(__($isComment ? 'moderation.notifications.auto_hidden.title_comment' : 'moderation.notifications.auto_hidden.title_post'))
            ->body(__($isComment ? 'moderation.notifications.auto_hidden.body_comment' : 'moderation.notifications.auto_hidden.body_post', [
                'title' => e($title),
                'space' => e((string) $post?->space?->name),
            ]))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->warning()
            ->viewData([
                'actor_uuid' => $authorUuid,
                'target_uuid' => $this->content->uuid,
            ]);

        $url = $post !== null
            ? app(CommunityUrls::class)->post($post, $notifiable, $isComment ? $this->content : null)
            : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('review')
                    ->label(__('moderation.notifications.auto_hidden.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}
