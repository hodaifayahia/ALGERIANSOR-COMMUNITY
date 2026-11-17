<?php

namespace App\Filament\Admin\Resources\PitchDays\Schemas;

use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Event;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The pitch day form (Phase 7 contract §8.2): title, date, optional link to an event of the institution, number of
 * winners (1–10) and description.
 */
class PitchDayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            InstitutionFields::select(),
            TextInput::make('title')
                ->label(__('models.attributes.title'))
                ->required()
                ->maxLength(160),
            DatePicker::make('held_on')
                ->label(__('models.attributes.held_on'))
                ->required(),
            Select::make('event_id')
                ->label(__('models.attributes.event'))
                ->placeholder(__('admin.common.not_set'))
                ->searchable()
                ->options(fn (Get $get): array => self::eventOptions($get('institution_id')))
                ->in(fn (Get $get): array => array_keys(self::eventOptions($get('institution_id')))),
            TextInput::make('winners_count')
                ->label(__('models.attributes.winners_count'))
                ->integer()
                ->required()
                ->default(3)
                ->minValue(1)
                ->maxValue(10),
            Textarea::make('description')
                ->label(__('models.attributes.description'))
                ->maxLength(5000)
                ->columnSpanFull(),
        ]);
    }

    /**
     * The latest events of the pitch day's institution (the current one when none is chosen).
     *
     * @return array<int, string>
     */
    private static function eventOptions(mixed $institutionId): array
    {
        $institutionId = is_numeric($institutionId) ? (int) $institutionId : InstitutionFields::currentId();

        return Event::query()
            ->when($institutionId !== null, fn ($query) => $query->where('institution_id', $institutionId))
            ->orderByDesc('starts_at')
            ->limit(100)
            ->pluck('title', 'id')
            ->all();
    }
}
