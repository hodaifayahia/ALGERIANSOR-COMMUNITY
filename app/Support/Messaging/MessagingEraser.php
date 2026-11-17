<?php

namespace App\Support\Messaging;

use App\Models\ContentReport;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\MessageDeletion;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Law 18-07 (ADR P56-M): erases a member's messages (and their files), participations, deletions and blocks, and the
 * reports filed by them or about their messages; exports their messaging data (counts and their own message texts).
 * Called by PurgeDeletedAccount (unrestricted) and ExportPersonalData. Conversations stay for the other participants.
 */
final class MessagingEraser
{
    public function eraseMember(User $user): void
    {
        $userId = (int) $user->getKey();
        $messageMorph = (new Message)->getMorphClass();

        ContentReport::withoutInstitutionScope()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('user_id', $userId)->where('reportable_type', $messageMorph))
                ->orWhere(fn (Builder $query) => $query
                    ->where('reportable_type', $messageMorph)
                    ->whereIn('reportable_id', Message::withoutInstitutionScope()->withTrashed()->select('id')->where('user_id', $userId))))
            ->delete();

        // Each message is force-deleted on its own so the media library removes its files from the disk.
        $this->ownMessages($userId)->with('media')->chunkById(100, function (Collection $messages): void {
            $messages->each(fn (Message $message) => $message->forceDelete());
        });

        MessageDeletion::query()->where('user_id', $userId)->delete();
        ConversationParticipant::query()->where('user_id', $userId)->delete();
        UserBlock::query()->where('blocker_id', $userId)->orWhere('blocked_id', $userId)->delete();
    }

    /**
     * @return array{conversations: int, blocked_members: int, messages: list<array{sent_at: string|null, conversation: string, body: string, attachments: int}>}
     */
    public function exportMember(User $user): array
    {
        $userId = (int) $user->getKey();

        $messages = $this->ownMessages($userId)
            ->withoutTrashed()
            ->with(['conversation' => fn ($query) => $query->withoutGlobalScopes(), 'media'])
            ->orderBy('id')
            ->get()
            ->map(fn (Message $message): array => [
                'sent_at' => $message->created_at?->toIso8601String(),
                'conversation' => (string) $message->conversation?->uuid,
                'body' => (string) $message->body,
                'attachments' => $message->media->count(),
            ])
            ->values()
            ->all();

        return [
            'conversations' => ConversationParticipant::query()->where('user_id', $userId)->count(),
            'blocked_members' => UserBlock::query()->where('blocker_id', $userId)->count(),
            'messages' => $messages,
        ];
    }

    /**
     * @return Builder<Message>
     */
    private function ownMessages(int $userId): Builder
    {
        return Message::withoutInstitutionScope()->withTrashed()->where('user_id', $userId);
    }
}
