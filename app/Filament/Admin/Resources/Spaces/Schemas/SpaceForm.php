<?php

namespace App\Filament\Admin\Resources\Spaces\Schemas;

use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Filament\Admin\Resources\Spaces\Support\SpaceParticipants;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Space;
use App\Rules\NoBannedWords;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Space and club form (Phase 4 contract §8.3): institution (national administrators, on creation only: memberships
 * never cross institutions), kind, access, name, owner, description, rules and cover. The owner is any active teacher
 * or student of the space's institution; it is not a column: the pages create the space through
 * SpaceMembership::createSpace() and change the owner through SpaceMembership::transferOwnership().
 */
class SpaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('community-admin.sections.details'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        InstitutionFields::select()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('owner_id', null))
                            ->disabledOn('edit')
                            ->helperText(__('community-admin.fields.institution_help'))
                            ->columnSpanFull(),
                        Select::make('kind')
                            ->label(__('models.attributes.space_kind'))
                            ->options(SpaceKind::class)
                            ->default(SpaceKind::Community)
                            ->required()
                            ->native(false)
                            ->helperText(__('community-admin.fields.kind_help')),
                        Select::make('access')
                            ->label(__('models.attributes.space_access'))
                            ->options(SpaceAccess::class)
                            ->default(SpaceAccess::Open)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(fn (mixed $state): ?string => self::access($state)?->description()),
                        TextInput::make('name')
                            ->label(__('models.attributes.name'))
                            ->required()
                            ->maxLength(120)
                            ->rule(new NoBannedWords),
                        Select::make('owner_id')
                            ->label(__('models.attributes.owner'))
                            ->helperText(__('community-admin.fields.owner_help'))
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->getSearchResultsUsing(fn (string $search, Get $get, ?Space $record): array => SpaceParticipants::search(self::institutionId($get, $record), $search))
                            ->getOptionLabelUsing(fn (mixed $value, Get $get, ?Space $record): ?string => SpaceParticipants::labelOf(self::institutionId($get, $record), $value))
                            ->rule(fn (Get $get, ?Space $record): Closure => SpaceParticipants::rule(fn (): ?int => self::institutionId($get, $record))),
                    ]),
                Section::make(__('community-admin.sections.texts'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        Textarea::make('description')
                            ->label(__('models.attributes.description'))
                            ->rows(3)
                            ->maxLength((int) config('asr.community.space_description_max', 1000))
                            ->rule(new NoBannedWords),
                        Textarea::make('rules')
                            ->label(__('models.attributes.rules'))
                            ->rows(5)
                            ->maxLength((int) config('asr.community.space_rules_max', 3000))
                            ->rule(new NoBannedWords),
                    ]),
                Section::make(__('community-admin.sections.cover'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('cover')
                            ->label(__('models.attributes.cover'))
                            ->helperText(__('community-admin.fields.cover_help', [
                                'size' => (string) round(self::coverMaxKilobytes() / 1024, 1),
                            ]))
                            ->collection(Space::COVER_COLLECTION)
                            ->conversion('thumb')
                            ->acceptedFileTypes(Space::publicImageMimeTypes())
                            ->maxSize(self::coverMaxKilobytes()),
                    ]),
            ]);
    }

    /**
     * The institution the owner is chosen in: the space's (edit), the national administrator's choice, or the
     * administrator's own institution.
     */
    public static function institutionId(Get $get, ?Space $record): ?int
    {
        if ($record?->exists) {
            return (int) $record->institution_id;
        }

        return InstitutionFields::actorIsNational()
            ? InstitutionFields::resolve($get('institution_id'))
            : InstitutionFields::currentId();
    }

    public static function coverMaxKilobytes(): int
    {
        return (int) config('asr.community.cover_max_kb', 4096);
    }

    private static function access(mixed $state): ?SpaceAccess
    {
        return $state instanceof SpaceAccess ? $state : SpaceAccess::tryFrom(is_string($state) ? $state : '');
    }
}
