<?php

namespace App\Filament\Admin\Resources\MfiJourneys\Pages;

use App\Filament\Admin\Resources\MfiJourneys\MfiJourneyResource;
use App\Models\MfiJourney;
use App\Models\User;
use App\Support\Incubator\IncubatorException;
use App\Support\Incubator\JourneyService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * One MFI journey with its submissions and feedback (Phase 7 contract §8.2); the committee assigns or clears the
 * mentor through JourneyService (which authorises `assignMentor`).
 */
class ViewMfiJourney extends ViewRecord
{
    protected static string $resource = MfiJourneyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assignMentor')
                ->label(__('incubator.actions.assign_mentor'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->authorize(fn (): bool => (bool) auth()->user()?->can('assignMentor', $this->journey()))
                ->fillForm(fn (): array => ['mentor_id' => $this->journey()->mentor_id])
                ->schema([
                    Select::make('mentor_id')
                        ->label(__('models.attributes.mentor'))
                        ->placeholder(__('incubator.fields.no_mentor'))
                        ->searchable()
                        ->options(fn (): array => app(JourneyService::class)->mentorCandidates($this->journey())
                            ->orderBy('users.name')
                            ->limit(300)
                            ->get()
                            ->mapWithKeys(fn (User $teacher): array => [(int) $teacher->getKey() => $teacher->display_name])
                            ->all()),
                ])
                ->action(function (array $data): void {
                    $actor = auth()->user();
                    $journey = $this->journey();
                    $teacher = filled($data['mentor_id'] ?? null)
                        ? app(JourneyService::class)->mentorCandidates($journey)->whereKey((int) $data['mentor_id'])->first()
                        : null;

                    try {
                        if (! $actor instanceof User || (filled($data['mentor_id'] ?? null) && $teacher === null)) {
                            throw JourneyService::refusal('invalid_mentor');
                        }

                        app(JourneyService::class)->assignMentor($actor, $journey, $teacher);
                    } catch (IncubatorException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    $journey->unsetRelation('mentor');
                    Notification::make()->success()->title(__('incubator.toasts.mentor_saved'))->send();
                }),
        ];
    }

    private function journey(): MfiJourney
    {
        $record = $this->getRecord();

        assert($record instanceof MfiJourney);

        return $record;
    }
}
