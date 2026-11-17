<?php

namespace App\Filament\Admin\Resources\ContactMessages\Actions;

use App\Console\Commands\PurgePublicDataCommand;
use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

/**
 * Handling actions of a contact message (Phase 3 contract §8.1), shared by the table and the view page: change the
 * status, assign it to oneself, keep an internal note, and reply with the visitor's own mail client (`mailto:`; the
 * platform sends nothing). Each of these needs `update` on the message (ContactMessagePolicy). Status and assignee
 * changes are logged by the model (log `engagement`, institution-less); the note and the message text never are.
 * The permanent deletions erase the message completely (forceDelete(), forceDeleteBulk()).
 */
final class ContactMessageActions
{
    /**
     * The status actions, in workflow order.
     *
     * @return list<Action>
     */
    public static function statuses(): array
    {
        return [
            self::status(ContactMessageStatus::InProgress, 'mark_in_progress', Heroicon::OutlinedClock),
            self::status(ContactMessageStatus::Answered, 'mark_answered', Heroicon::OutlinedCheckCircle),
            self::status(ContactMessageStatus::Closed, 'mark_closed', Heroicon::OutlinedArchiveBox),
            self::status(ContactMessageStatus::Spam, 'mark_spam', Heroicon::OutlinedNoSymbol),
        ];
    }

    public static function status(ContactMessageStatus $status, string $label, Heroicon $icon): Action
    {
        return Action::make('status_'.$status->value)
            ->label(__('engagement.admin.contact_messages.actions.'.$label))
            ->icon($icon)
            ->color($status->getColor())
            ->authorize('update')
            ->visible(fn (ContactMessage $record): bool => ! $record->trashed() && $record->status !== $status)
            ->action(function (ContactMessage $record) use ($status): void {
                $record->forceFill([
                    'status' => $status,
                    'handled_at' => $status->isOpen() ? null : now(),
                ])->save();
            })
            ->successNotificationTitle(__('engagement.admin.contact_messages.actions.status_changed'));
    }

    public static function assignToMe(): Action
    {
        return Action::make('assignToMe')
            ->label(__('engagement.admin.contact_messages.actions.assign_to_me'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('gray')
            ->authorize('update')
            ->visible(fn (ContactMessage $record): bool => ! $record->trashed() && $record->assigned_to !== self::actorId())
            ->action(function (ContactMessage $record): void {
                $record->forceFill(['assigned_to' => self::actorId()])->save();
            })
            ->successNotificationTitle(__('engagement.admin.contact_messages.actions.assigned'));
    }

    public static function note(): Action
    {
        return Action::make('note')
            ->label(__('engagement.admin.contact_messages.actions.note'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->authorize('update')
            ->visible(fn (ContactMessage $record): bool => ! $record->trashed())
            ->fillForm(fn (ContactMessage $record): array => ['admin_note' => $record->admin_note])
            ->schema([
                Textarea::make('admin_note')
                    ->label(__('models.attributes.admin_note'))
                    ->helperText(__('engagement.admin.contact_messages.actions.note_help'))
                    ->maxLength(5000)
                    ->rows(5),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                $note = is_string($data['admin_note'] ?? null) ? trim($data['admin_note']) : '';

                $record->forceFill(['admin_note' => $note === '' ? null : $note])->save();
            })
            ->successNotificationTitle(__('engagement.admin.contact_messages.actions.note_saved'));
    }

    /**
     * Opens the administrator's mail client on a reply; nothing is sent by the platform.
     */
    public static function reply(): Action
    {
        return Action::make('reply')
            ->label(__('engagement.admin.contact_messages.actions.reply'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('primary')
            ->authorize('view')
            ->visible(fn (ContactMessage $record): bool => ! $record->trashed())
            ->url(fn (ContactMessage $record): string => self::mailto($record));
    }

    /**
     * Permanent deletion (ContactMessagePolicy::forceDelete). It erases the message the same way as the retention
     * purge (PurgePublicDataCommand::erase): its audit entries, the administrators' bell entries naming the sender,
     * then the row, without writing a last entry, as Law 18-07 expects.
     */
    public static function forceDelete(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->using(function (ContactMessage $record): bool {
                PurgePublicDataCommand::erase($record);

                return true;
            });
    }

    /**
     * Bulk permanent deletion, erasing each selected message like forceDelete().
     */
    public static function forceDeleteBulk(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->using(function (EloquentCollection|Collection|LazyCollection $records): void {
                foreach ($records as $record) {
                    if ($record instanceof ContactMessage) {
                        PurgePublicDataCommand::erase($record);
                    }
                }
            });
    }

    /**
     * A `mailto:` link to the sender with the subject prefilled (RFC 6068, each part percent-encoded).
     */
    public static function mailto(ContactMessage $record): string
    {
        $subject = __('engagement.admin.contact_messages.actions.reply_subject', ['subject' => Str::limit($record->subject, 150, '')]);

        return 'mailto:'.str_replace('%40', '@', rawurlencode($record->email)).'?subject='.rawurlencode($subject);
    }

    private static function actorId(): ?int
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? (int) $user->getKey() : null;
    }
}
