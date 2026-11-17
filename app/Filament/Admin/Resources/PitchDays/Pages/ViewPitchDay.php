<?php

namespace App\Filament\Admin\Resources\PitchDays\Pages;

use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use App\Models\PitchDay;
use App\Models\User;
use App\Support\Incubator\IncubatorException;
use App\Support\Incubator\PitchDayService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * One pitch day with its jurors and ranked entries (Phase 7 contract §8.2): open scoring (≥ 1 juror and ≥ 1 entry)
 * and close (ranking, winners, results notified), through PitchDayService.
 */
class ViewPitchDay extends ViewRecord
{
    protected static string $resource = PitchDayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openScoring')
                ->label(__('incubator.actions.open_scoring'))
                ->icon(Heroicon::OutlinedPlay)
                ->color('success')
                ->visible(fn (): bool => (bool) auth()->user()?->can('openScoring', $this->day()))
                ->requiresConfirmation()
                ->modalDescription(__('incubator.actions.open_scoring_description'))
                ->action(fn () => $this->run(
                    fn (User $actor) => app(PitchDayService::class)->openScoring($actor, $this->day()),
                    'incubator.toasts.scoring_opened',
                )),
            Action::make('close')
                ->label(__('incubator.actions.close_day'))
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn (): bool => (bool) auth()->user()?->can('close', $this->day()))
                ->requiresConfirmation()
                ->modalDescription(__('incubator.actions.close_day_description'))
                ->action(fn () => $this->run(
                    fn (User $actor) => app(PitchDayService::class)->close($actor, $this->day()),
                    'incubator.toasts.day_closed',
                )),
            EditAction::make(),
        ];
    }

    /**
     * @param  Closure(User): mixed  $write
     */
    private function run(Closure $write, string $successKey): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        try {
            $write($actor);
        } catch (IncubatorException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        $this->day()->refresh();
        Notification::make()->success()->title(__($successKey))->send();
    }

    private function day(): PitchDay
    {
        $record = $this->getRecord();

        assert($record instanceof PitchDay);

        return $record;
    }
}
