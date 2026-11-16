<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\AccountStatus;
use App\Filament\Admin\Resources\Users\Support\AccountStatusWorkflow;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Exports\UserExporter;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Password;
use LogicException;
use STS\FilamentImpersonate\Actions\Impersonate;

/**
 * Member account actions, shared by the users table, the member page and the dashboard widgets.
 * Every action is authorized through UserPolicy (plus the status rules of AccountStatusWorkflow).
 */
final class UserActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('admin.users.actions.approve.label'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalHeading(fn (User $record): string => __('admin.users.actions.approve.modal_heading', ['name' => $record->display_name]))
            ->modalDescription(__('admin.users.actions.approve.modal_description'))
            ->modalSubmitActionLabel(__('admin.users.actions.approve.submit'))
            ->authorize('approve')
            ->action(fn (User $record) => app(AccountStatusWorkflow::class)->approve($record, self::actor()))
            ->successNotificationTitle(__('admin.users.actions.approve.success'));
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(__('admin.users.actions.reject.label'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalIcon(Heroicon::OutlinedXCircle)
            ->modalHeading(fn (User $record): string => __('admin.users.actions.reject.modal_heading', ['name' => $record->display_name]))
            ->modalDescription(__('admin.users.actions.reject.modal_description'))
            ->modalSubmitActionLabel(__('admin.users.actions.reject.submit'))
            ->schema([
                self::reasonField(__('admin.users.actions.reject.reason'), __('admin.users.actions.reject.reason_help')),
            ])
            ->authorize('approve')
            ->action(fn (User $record, array $data) => app(AccountStatusWorkflow::class)->reject($record, self::actor(), (string) $data['reason']))
            ->successNotificationTitle(__('admin.users.actions.reject.success'));
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label(__('admin.users.actions.suspend.label'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->modalIcon(Heroicon::OutlinedNoSymbol)
            ->modalHeading(fn (User $record): string => __('admin.users.actions.suspend.modal_heading', ['name' => $record->display_name]))
            ->modalDescription(__('admin.users.actions.suspend.modal_description'))
            ->modalSubmitActionLabel(__('admin.users.actions.suspend.submit'))
            ->schema([
                self::reasonField(__('admin.users.actions.suspend.reason'), __('admin.users.actions.suspend.reason_help')),
            ])
            ->authorize(fn (User $record): bool => AccountStatusWorkflow::canSuspend(self::actor(), $record))
            ->action(fn (User $record, array $data) => app(AccountStatusWorkflow::class)->suspend($record, self::actor(), (string) $data['reason']))
            ->successNotificationTitle(__('admin.users.actions.suspend.success'));
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivate')
            ->label(__('admin.users.actions.reactivate.label'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('success')
            ->modalIcon(Heroicon::OutlinedArrowPath)
            ->modalHeading(fn (User $record): string => __('admin.users.actions.reactivate.modal_heading', ['name' => $record->display_name]))
            ->modalDescription(fn (User $record): string => $record->status === AccountStatus::Rejected
                ? __('admin.users.actions.reactivate.modal_description_rejected')
                : __('admin.users.actions.reactivate.modal_description'))
            ->modalSubmitActionLabel(__('admin.users.actions.reactivate.submit'))
            ->schema([
                self::reasonField(__('admin.users.actions.reactivate.note'), __('admin.users.actions.reactivate.note_help'), required: false),
            ])
            ->authorize(fn (User $record): bool => AccountStatusWorkflow::canReactivate(self::actor(), $record))
            ->action(fn (User $record, array $data) => app(AccountStatusWorkflow::class)->reactivate($record, self::actor(), filled($data['reason'] ?? null) ? (string) $data['reason'] : null))
            ->successNotificationTitle(__('admin.users.actions.reactivate.success'));
    }

    /**
     * Sign in as the member for support (UserPolicy::impersonate: never yourself, never an administrator,
     * active accounts only), landing on the member's own home page. The package's banner, shown in every
     * panel, offers the way back.
     *
     * Active, verified accounts only: an unverified member lands on the e-mail verification notice, outside
     * the panels, where neither the banner nor the way back is shown.
     */
    public static function impersonate(): Impersonate
    {
        return Impersonate::make()
            ->label(__('admin.users.actions.impersonate.label'))
            ->icon(Heroicon::OutlinedFingerPrint)
            ->authorize('impersonate')
            ->hidden(fn (User $record): bool => ! $record->hasVerifiedEmail())
            ->redirectTo(fn (User $record): string => $record->homeUrl());
    }

    public static function sendPasswordResetLink(): Action
    {
        return Action::make('sendPasswordResetLink')
            ->label(__('admin.users.actions.send_reset_link.label'))
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedKey)
            ->modalHeading(__('admin.users.actions.send_reset_link.modal_heading'))
            ->modalDescription(fn (User $record): string => __('admin.users.actions.send_reset_link.modal_description', ['email' => $record->email]))
            ->modalSubmitActionLabel(__('admin.users.actions.send_reset_link.submit'))
            ->authorize('update')
            ->visible(fn (User $record): bool => ! $record->trashed() && $record->status->canSignIn())
            ->action(function (User $record): void {
                $status = Password::broker()->sendResetLink(['email' => $record->email]);

                if ($status === Password::RESET_LINK_SENT) {
                    Notification::make()
                        ->success()
                        ->title(__('admin.users.actions.send_reset_link.success'))
                        ->body(__('admin.users.actions.send_reset_link.success_body', ['email' => $record->email]))
                        ->send();

                    return;
                }

                Notification::make()
                    ->danger()
                    ->title(__('admin.users.actions.send_reset_link.failure'))
                    ->body(__($status))
                    ->send();
            });
    }

    public static function approveBulk(): BulkAction
    {
        return BulkAction::make('approveSelected')
            ->label(__('admin.users.actions.approve.bulk_label'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(__('admin.users.actions.approve.bulk_modal_heading'))
            ->modalDescription(__('admin.users.actions.approve.bulk_modal_description'))
            ->modalSubmitActionLabel(__('admin.users.actions.approve.submit'))
            ->authorize(fn (): bool => self::actor()->checkPermissionTo('Approve:User'))
            ->authorizeIndividualRecords('approve')
            ->action(function (Collection $records): void {
                $workflow = app(AccountStatusWorkflow::class);
                $actor = self::actor();

                foreach ($records as $record) {
                    if ($record instanceof User) {
                        $workflow->approve($record, $actor);
                    }
                }
            })
            ->successNotificationTitle(__('admin.users.actions.approve.bulk_success'))
            ->failureNotificationTitle(fn (int $successCount, int $totalCount): string => $successCount > 0
                ? __('admin.users.actions.approve.bulk_partial', ['success' => $successCount, 'total' => $totalCount])
                : __('admin.users.actions.approve.bulk_none'))
            ->deselectRecordsAfterCompletion();
    }

    public static function suspendBulk(): BulkAction
    {
        return BulkAction::make('suspendSelected')
            ->label(__('admin.users.actions.suspend.bulk_label'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->modalHeading(__('admin.users.actions.suspend.bulk_modal_heading'))
            ->modalDescription(__('admin.users.actions.suspend.bulk_modal_description'))
            ->modalSubmitActionLabel(__('admin.users.actions.suspend.submit'))
            ->schema([
                self::reasonField(__('admin.users.actions.suspend.reason'), __('admin.users.actions.suspend.reason_help')),
            ])
            ->authorize(fn (): bool => self::actor()->checkPermissionTo('Update:User'))
            ->authorizeIndividualRecords(fn (User $record): bool => AccountStatusWorkflow::canSuspend(self::actor(), $record))
            ->action(function (Collection $records, array $data): void {
                $workflow = app(AccountStatusWorkflow::class);
                $actor = self::actor();

                foreach ($records as $record) {
                    if ($record instanceof User) {
                        $workflow->suspend($record, $actor, (string) $data['reason']);
                    }
                }
            })
            ->successNotificationTitle(__('admin.users.actions.suspend.bulk_success'))
            ->failureNotificationTitle(fn (int $successCount, int $totalCount): string => $successCount > 0
                ? __('admin.users.actions.suspend.bulk_partial', ['success' => $successCount, 'total' => $totalCount])
                : __('admin.users.actions.suspend.bulk_none'))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Permanent deletion of a deleted account (UserPolicy::forceDelete). It erases the related data the
     * same way as the scheduled purge (PurgeDeletedAccount: photo files, tokens, notifications, sessions,
     * reset tokens and the activity entries about the member), as Law 18-07 expects.
     */
    public static function forceDelete(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->using(function (User $record): bool {
                app(PurgeDeletedAccount::class)->handle($record);

                return true;
            });
    }

    /**
     * Bulk permanent deletion, for deleted accounts only: active accounts selected in the "with deleted"
     * view are skipped (and counted in the partial-failure notification), never erased.
     */
    public static function forceDeleteBulk(): ForceDeleteBulkAction
    {
        return ForceDeleteBulkAction::make()
            ->authorizeIndividualRecords(fn (User $record): bool => $record->trashed() && self::actor()->can('forceDelete', $record))
            ->using(function (Collection $records): void {
                $purge = app(PurgeDeletedAccount::class);

                foreach ($records as $record) {
                    if ($record instanceof User) {
                        $purge->handle($record);
                    }
                }
            });
    }

    /**
     * Export of the filtered table (CSV or XLSX), rendered in the language of the member who starts it.
     */
    public static function export(): ExportAction
    {
        return ExportAction::make()
            ->exporter(UserExporter::class)
            ->pluralModelLabel(fn (): string => UserResource::getPluralModelLabel())
            ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
            ->options(fn (): array => UserExporter::exportOptions())
            ->columnMappingColumns(2)
            ->authorize('viewAny');
    }

    public static function exportBulk(): ExportBulkAction
    {
        return ExportBulkAction::make()
            ->exporter(UserExporter::class)
            ->pluralModelLabel(fn (): string => UserResource::getPluralModelLabel())
            ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
            ->options(fn (): array => UserExporter::exportOptions())
            ->columnMappingColumns(2)
            ->authorize('viewAny');
    }

    protected static function reasonField(string $label, string $helperText, bool $required = true): Textarea
    {
        return Textarea::make('reason')
            ->label($label)
            ->helperText($helperText)
            ->required($required)
            ->maxLength(1000)
            ->rows(3);
    }

    protected static function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Account actions need an authenticated member.');
        }

        return $user;
    }
}
