<?php

namespace App\Support\Messaging;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\ContentReport;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageDeletion;
use App\Models\User;
use App\Settings\MessagingSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;

/**
 * Messages (Phases 5-6 contract §6, ADR P56-E, P56-F): send (plain text and private attachments), edit within the
 * window, delete for me / for everyone, report into the Phase 4 report queue and administrative removal. Nothing is
 * written to the activity log for messages (contract §10).
 */
final class MessageService
{
    /**
     * Rate-limit buckets: config key under `asr.messaging.limits` and decay in seconds.
     *
     * @var array<string, array{0: string, 1: int}>
     */
    private const array LIMITS = [
        'messages' => ['messages_per_minute', 60],
        'conversations' => ['conversations_per_hour', 3600],
        'reports' => ['reports_per_hour', 3600],
    ];

    /**
     * A body or files are required; touches the conversation's `last_message_at`. Files are uploaded files (Livewire
     * temporary uploads included): images or PDF, at most `attachments_max_files`, each within the size setting.
     *
     * @param  array<int, mixed>  $files
     *
     * @throws MessagingException
     */
    public function send(User $sender, Conversation $conversation, ?string $body, array $files = []): Message
    {
        Gate::forUser($sender)->authorize('send', $conversation);

        $body = $this->cleanBody($body);
        $files = array_values($files);

        if ($body === '' && $files === []) {
            throw MessagingException::because('empty');
        }

        $this->validateFiles($files);
        self::throttle('messages', $sender);

        return DB::transaction(function () use ($sender, $conversation, $body, $files): Message {
            $message = Message::query()->create([
                'institution_id' => $conversation->institution_id,
                'conversation_id' => $conversation->getKey(),
                'user_id' => $sender->getKey(),
                'body' => $body === '' ? null : $body,
            ]);

            foreach ($files as $file) {
                try {
                    $message->addMedia($file)->toMediaCollection(Message::ATTACHMENTS_COLLECTION);
                } catch (FileCannotBeAdded) {
                    throw MessagingException::because('invalid_file');
                }
            }

            $conversation->forceFill(['last_message_at' => $message->created_at])->save();

            $conversation->participantFor($sender)?->update(['last_read_message_id' => $message->getKey()]);

            return $message;
        });
    }

    /**
     * @throws MessagingException
     */
    public function edit(User $sender, Message $message, string $body): Message
    {
        Gate::forUser($sender)->authorize('update', $message);

        $body = $this->cleanBody($body);

        if ($body === '' && ! $message->hasMedia(Message::ATTACHMENTS_COLLECTION)) {
            throw MessagingException::because('empty');
        }

        $message->update(['body' => $body === '' ? null : $body, 'edited_at' => now()]);

        return $message;
    }

    /**
     * Keeps the row (soft delete), blanks the body and removes the attachments (ADR P56-F).
     */
    public function deleteForEveryone(User $sender, Message $message): void
    {
        Gate::forUser($sender)->authorize('deleteForEveryone', $message);

        $this->erase($message);
    }

    public function deleteForMe(User $user, Message $message): void
    {
        Gate::forUser($user)->authorize('deleteForMe', $message);

        MessageDeletion::query()->firstOrCreate([
            'message_id' => $message->getKey(),
            'user_id' => $user->getKey(),
        ]);
    }

    /**
     * Files a report in the Phase 4 queue (reportable Message), once per member and message (ADR P56-E).
     *
     * @throws MessagingException
     */
    public function report(User $reporter, Message $message, ReportReason $reason, ?string $details = null): ContentReport
    {
        Gate::forUser($reporter)->authorize('report', $message);

        if ($this->reports($message)->where('user_id', $reporter->getKey())->exists()) {
            throw MessagingException::because('already_reported');
        }

        self::throttle('reports', $reporter);

        $details = $details === null ? '' : Str::limit(trim($details), 500, '');

        try {
            return ContentReport::query()->create([
                'institution_id' => $message->institution_id,
                'reportable_type' => $message->getMorphClass(),
                'reportable_id' => $message->getKey(),
                'user_id' => $reporter->getKey(),
                'reason' => $reason,
                'details' => $details === '' ? null : $details,
                'status' => ReportStatus::Open,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw MessagingException::because('already_reported');
        }
    }

    /**
     * Removes a reported message for everyone and marks its open reports actioned.
     */
    public function adminRemove(User $actor, Message $message, ?string $note = null): void
    {
        Gate::forUser($actor)->authorize('adminRemove', $message);

        DB::transaction(function () use ($actor, $message, $note): void {
            if (! $message->trashed()) {
                $this->erase($message);
            }

            $this->resolveReports($actor, $message, ReportStatus::Actioned, $note);
        });
    }

    /**
     * Closes the message's open reports without action (the message is acceptable). Returns how many were closed.
     */
    public function dismissReports(User $actor, Message $message, ?string $note = null): int
    {
        Gate::forUser($actor)->authorize('adminRemove', $message);

        return $this->resolveReports($actor, $message, ReportStatus::Dismissed, $note);
    }

    /**
     * Hits a rate-limit bucket (`messaging:{bucket}:{user id}`).
     *
     * @throws MessagingException when the limit is reached
     */
    public static function throttle(string $bucket, User $user): void
    {
        if (! isset(self::LIMITS[$bucket])) {
            throw new InvalidArgumentException("Unknown messaging rate-limit bucket [{$bucket}].");
        }

        [$configKey, $decay] = self::LIMITS[$bucket];
        $key = 'messaging:'.$bucket.':'.$user->getKey();
        $limit = max(1, (int) config('asr.messaging.limits.'.$configKey, 20));

        if (! RateLimiter::attempt($key, $limit, static fn (): bool => true, $decay)) {
            throw MessagingException::because('rate_limited', ['seconds' => RateLimiter::availableIn($key)]);
        }
    }

    private function erase(Message $message): void
    {
        DB::transaction(function () use ($message): void {
            $message->clearMediaCollection(Message::ATTACHMENTS_COLLECTION);
            $message->forceFill(['body' => null])->save();
            $message->delete();
        });
    }

    private function resolveReports(User $actor, Message $message, ReportStatus $status, ?string $note): int
    {
        $note = $note === null ? '' : Str::limit(trim($note), 500, '');

        return $this->reports($message)->where('status', ReportStatus::Open->value)->update([
            'status' => $status->value,
            'resolved_by' => $actor->getKey(),
            'resolved_at' => now(),
            'resolution_note' => $note === '' ? null : $note,
        ]);
    }

    /**
     * @return Builder<ContentReport>
     */
    private function reports(Message $message): Builder
    {
        return ContentReport::withoutInstitutionScope()
            ->where('reportable_type', $message->getMorphClass())
            ->where('reportable_id', $message->getKey());
    }

    private function cleanBody(?string $body): string
    {
        $body = trim(str_replace("\r\n", "\n", (string) $body));
        $max = max(1, (int) config('asr.messaging.body_max', 4000));

        if (mb_strlen($body) > $max) {
            throw MessagingException::because('too_long', ['count' => $max]);
        }

        return $body;
    }

    /**
     * @param  list<mixed>  $files
     */
    private function validateFiles(array $files): void
    {
        if ($files === []) {
            return;
        }

        $max = max(1, (int) config('asr.messaging.attachments_max_files', 4));

        if (count($files) > $max) {
            throw MessagingException::because('too_many_files', ['count' => $max]);
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                throw MessagingException::because('invalid_file');
            }
        }

        $validator = Validator::make(['files' => $files], [
            'files.*' => [
                'file',
                'mimetypes:'.implode(',', Message::attachmentMimeTypes()),
                'max:'.MessagingSettings::attachmentMaxKb(),
            ],
        ]);

        if ($validator->fails()) {
            throw MessagingException::because('invalid_file_size', ['kb' => MessagingSettings::attachmentMaxKb()]);
        }
    }
}
