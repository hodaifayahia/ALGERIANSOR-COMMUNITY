<?php

declare(strict_types=1);

namespace App\Filament\Shared\Resources\Events\Schemas;

use App\Enums\EventFormat;
use App\Enums\EventType;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Rules\RichTextMaxLength;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Form of EventResource (Phases 5-6 contract §3, §8.2): details, schedule (ends after it starts, deadline not after the
 * start), place or link required by the format, capacity and waiting list, public listing. The institution is chosen
 * by national administrators only; EventService checks every rule again and sanitises the description.
 */
class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('events.form.sections.details'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        InstitutionFields::select()
                            ->required()
                            ->disabledOn('edit')
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label(__('models.attributes.title'))
                            ->required()
                            ->maxLength((int) config('asr.events.title_max', 160))
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label(__('models.attributes.event_type'))
                            ->options(EventType::class)
                            ->default(EventType::Workshop)
                            ->required()
                            ->native(false),
                        Select::make('format')
                            ->label(__('models.attributes.event_format'))
                            ->options(EventFormat::class)
                            ->default(EventFormat::OnSite)
                            ->required()
                            ->native(false)
                            ->live(),
                        TextInput::make('location')
                            ->label(__('models.attributes.location'))
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => self::format($get)->needsLocation())
                            ->required(fn (Get $get): bool => self::format($get)->needsLocation()),
                        TextInput::make('online_url')
                            ->label(__('models.attributes.online_url'))
                            ->url()
                            ->maxLength(2048)
                            ->helperText(__('events.form.online_url_help'))
                            ->visible(fn (Get $get): bool => self::format($get)->needsLink())
                            ->required(fn (Get $get): bool => self::format($get)->needsLink()),
                        RichEditor::make('description')
                            ->label(__('models.attributes.description'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['blockquote', 'bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->fileAttachments(false)
                            ->rule(new RichTextMaxLength((int) config('asr.events.description_max', 20000)))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('events.form.sections.schedule'))
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label(__('models.attributes.starts_at'))
                            ->seconds(false)
                            ->required(),
                        DateTimePicker::make('ends_at')
                            ->label(__('models.attributes.ends_at'))
                            ->seconds(false)
                            ->required()
                            ->after('starts_at'),
                        DateTimePicker::make('registration_deadline')
                            ->label(__('models.attributes.registration_deadline'))
                            ->seconds(false)
                            ->beforeOrEqual('starts_at')
                            ->helperText(__('events.form.deadline_help')),
                    ]),
                Section::make(__('events.form.sections.registration'))
                    ->icon(Heroicon::OutlinedTicket)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextInput::make('capacity')
                            ->label(__('models.attributes.capacity'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100000)
                            ->helperText(__('events.form.capacity_help')),
                        Toggle::make('waitlist_enabled')
                            ->label(__('models.attributes.waitlist_enabled'))
                            ->default(true),
                        Toggle::make('is_public')
                            ->label(__('models.attributes.is_public'))
                            ->helperText(__('events.form.is_public_help'))
                            ->default(false),
                    ]),
            ]);
    }

    private static function format(Get $get): EventFormat
    {
        $state = $get('format');

        if ($state instanceof EventFormat) {
            return $state;
        }

        return (is_string($state) ? EventFormat::tryFrom($state) : null) ?? EventFormat::OnSite;
    }
}
