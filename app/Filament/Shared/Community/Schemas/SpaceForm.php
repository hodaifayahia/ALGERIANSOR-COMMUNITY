<?php

namespace App\Filament\Shared\Community\Schemas;

use App\Enums\SpaceAccess;
use App\Models\Space;
use App\Rules\NoBannedWords;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * The member form of a space (Phase 4 contract §8.1): a teacher creates an ordinary space and its owner edits it.
 * Name, access, description, rules and cover; the kind is never chosen here (clubs are created in /admin, ADR P4-K).
 * SpaceMembership::createSpace() re-checks the texts.
 */
final class SpaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')
                ->label(__('spaces.form.name'))
                ->required()
                ->maxLength(120)
                ->rule(new NoBannedWords),
            Select::make('access')
                ->label(__('spaces.form.access'))
                ->options(SpaceAccess::class)
                ->default(SpaceAccess::Open)
                ->required()
                ->native(false)
                ->live()
                ->helperText(fn (mixed $state): ?string => self::access($state)?->description()),
            Textarea::make('description')
                ->label(__('spaces.form.description'))
                ->rows(3)
                ->maxLength((int) config('asr.community.space_description_max', 1000))
                ->rule(new NoBannedWords),
            Textarea::make('rules')
                ->label(__('spaces.form.rules'))
                ->helperText(__('spaces.form.rules_help'))
                ->rows(4)
                ->maxLength((int) config('asr.community.space_rules_max', 3000))
                ->rule(new NoBannedWords),
            SpatieMediaLibraryFileUpload::make('cover')
                ->label(__('spaces.form.cover'))
                ->helperText(__('spaces.form.cover_help', [
                    'size' => (string) round(self::coverMaxKilobytes() / 1024, 1),
                ]))
                ->collection(Space::COVER_COLLECTION)
                ->conversion('thumb')
                ->image()
                ->acceptedFileTypes(Space::publicImageMimeTypes())
                ->maxSize(self::coverMaxKilobytes()),
        ]);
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
