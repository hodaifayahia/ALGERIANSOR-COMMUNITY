<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Members\GraduationRefused;
use App\Actions\Members\RevertGraduation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Revert a graduation recorded by mistake (ADR-045): the alumnus becomes a student again. Offered when
 * UserPolicy::revertGraduation allows it (alumni only, an account the actor manages); RevertGraduation re-checks.
 */
class RevertGraduationAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'revertGraduation';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('alumni.actions.revert.label'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedArrowUturnLeft)
            ->modalHeading(fn (User $record): string => __('alumni.actions.revert.modal_heading', ['name' => $record->display_name]))
            ->modalDescription(__('alumni.actions.revert.modal_description'))
            ->modalSubmitActionLabel(__('alumni.actions.revert.submit'))
            ->authorize('revertGraduation')
            ->action(function (User $record): void {
                try {
                    app(RevertGraduation::class)->handle($record, GraduateAction::actor());
                } catch (GraduationRefused $exception) {
                    Notification::make()
                        ->danger()
                        ->title(__('alumni.actions.revert.refused'))
                        ->body($exception->getMessage())
                        ->send();

                    $this->cancel();
                }
            })
            ->successNotificationTitle(__('alumni.actions.revert.success'))
            ->successRedirectUrl(fn (User $record, mixed $livewire): ?string => GraduateAction::editPageUrl($record, $livewire));
    }
}
