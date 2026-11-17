<?php

namespace App\Filament\Shared\Resources\Initiatives\Schemas;

use App\Enums\InitiativeStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Cause;
use App\Models\Initiative;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Rules\RichTextMaxLength;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Form of InitiativeResource (Phases 5-6 contract §8.2): what, where, when, how many volunteers, its causes and (in
 * /admin) its supervisor. Saved through InitiativeService, which validates and sanitises again.
 */
class InitiativeForm
{
    public const int DESCRIPTION_MAX = 20000;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('volunteering.resource.sections.details'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    InstitutionFields::select()
                        ->required()
                        ->live()
                        ->hiddenOn('edit')
                        ->columnSpanFull(),
                    TextInput::make('title')
                        ->label(__('models.attributes.title'))
                        ->required()
                        ->maxLength(160)
                        ->columnSpanFull(),
                    Select::make('causes')
                        ->label(__('models.attributes.causes'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->options(fn (Get $get, ?Initiative $record): array => self::causeOptions(self::institutionId($get, $record)))
                        ->columnSpanFull(),
                    RichEditor::make('description')
                        ->label(__('models.attributes.description'))
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'link'],
                            ['h2', 'h3'],
                            ['blockquote', 'bulletList', 'orderedList'],
                            ['undo', 'redo'],
                        ])
                        ->fileAttachments(false)
                        ->rules([new RichTextMaxLength(self::DESCRIPTION_MAX)])
                        ->columnSpanFull(),
                    TextInput::make('location')
                        ->label(__('models.attributes.location'))
                        ->maxLength(255),
                    Select::make('supervisor_id')
                        ->label(__('models.attributes.supervisor'))
                        ->helperText(__('volunteering.resource.supervisor_help'))
                        ->searchable()
                        ->native(false)
                        ->options(fn (Get $get, ?Initiative $record): array => self::supervisorOptions(self::institutionId($get, $record)))
                        ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin'),
                ]),
            Section::make(__('volunteering.resource.sections.schedule'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('starts_on')
                        ->label(__('models.attributes.starts_on'))
                        ->required()
                        ->native(false),
                    DatePicker::make('ends_on')
                        ->label(__('models.attributes.ends_on'))
                        ->afterOrEqual('starts_on')
                        ->native(false),
                    TextInput::make('slots')
                        ->label(__('models.attributes.slots'))
                        ->helperText(__('volunteering.resource.slots_help'))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(100000),
                    Select::make('status')
                        ->label(__('models.attributes.initiative_status'))
                        ->options(InitiativeStatus::class)
                        ->default(InitiativeStatus::Draft->value)
                        ->required()
                        ->native(false),
                ]),
        ]);
    }

    /**
     * The record's institution, else the national administrator's choice, else the signed-in member's own.
     */
    public static function institutionId(Get $get, ?Initiative $record): ?int
    {
        if ($record !== null) {
            return (int) $record->institution_id;
        }

        $user = Filament::auth()->user();

        return InstitutionFields::actorIsNational()
            ? InstitutionFields::resolve($get('institution_id'))
            : ($user instanceof User ? $user->institution_id : null);
    }

    /**
     * Active causes shared by everyone or local to the institution.
     *
     * @return array<int, string>
     */
    public static function causeOptions(?int $institutionId): array
    {
        return Cause::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->active()
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('institution_id')
                ->when($institutionId !== null, fn (Builder $query): Builder => $query->orWhere('institution_id', $institutionId)))
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Cause $cause): array => [(int) $cause->id => $cause->name])
            ->all();
    }

    /**
     * Active teachers of the institution.
     *
     * @return array<int, string>
     */
    public static function supervisorOptions(?int $institutionId): array
    {
        if ($institutionId === null) {
            return [];
        }

        return User::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Teacher->value)
            ->orderBy('name')
            ->limit(500)
            ->get()
            ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => $user->display_name.' — '.$user->email])
            ->all();
    }
}
