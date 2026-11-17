<?php

namespace App\Filament\Shared\Pages\Incubator\Concerns;

use App\Models\LeanCanvas;
use App\Models\MfiJourney;
use App\Support\Incubator\IncubatorException;
use App\Support\Projects\ProjectsException;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Shared behaviour of the incubator pages: runs a service write and reports its outcome (business refusals, denied
 * abilities and validation errors become a danger notification), and the read-only canvas history slide-over.
 */
trait RunsIncubatorWrites
{
    /**
     * @param  Closure(): mixed  $write
     * @param  string|Closure(mixed): string  $successKey  a translation key, or a closure of the write's result
     */
    protected function attempt(Closure $write, string|Closure $successKey): bool
    {
        try {
            $result = $write();
        } catch (IncubatorException|ProjectsException|AuthorizationException $exception) {
            $this->refuse($exception->getMessage());

            return false;
        } catch (ValidationException $exception) {
            $this->refuse((string) collect($exception->errors())->flatten()->first());

            return false;
        }

        $this->forgetResolved();
        $key = $successKey instanceof Closure ? $successKey($result) : $successKey;
        Notification::make()->success()->title(__($key))->send();

        return true;
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    /**
     * Drops the models cached for the request so the next read sees the write.
     */
    abstract protected function forgetResolved(): void;

    /**
     * Every canvas version of the journey, newest first, in a read-only slide-over.
     *
     * @param  Closure(): ?MfiJourney  $journey
     */
    protected function canvasHistoryAction(Closure $journey): Action
    {
        return Action::make('canvasHistory')
            ->label(__('incubator.actions.canvas_history'))
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (): bool => ($journey()?->canvases()->count() ?? 0) > 1)
            ->slideOver()
            ->modalHeading(__('incubator.actions.canvas_history'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('incubator.actions.close'))
            ->modalContent(fn () => view('filament.incubator.partials.canvas-history', [
                'canvases' => $journey()?->canvases()->with('author')->get() ?? collect(),
                'blocks' => LeanCanvas::BLOCKS,
            ]));
    }
}
