<?php

namespace App\Filament\Admin\Resources\Faculties\Pages;

use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\Faculties\Tables\FacultiesTable;
use App\Models\Faculty;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Sluggable\Actions\GenerateSlugAction;
use Spatie\Sluggable\Support\Config;

class EditFaculty extends EditRecord
{
    protected static string $resource = FacultyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            FacultiesTable::deleteAction(),
        ];
    }

    /**
     * A faculty moved to another institution (only possible while it has no departments or members) keeps its slug
     * unless the new institution already uses it: slugs are unique per institution (contract D6), so the slug then
     * gets the package's numeric suffix instead of hitting the unique index.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data);

        if ($record instanceof Faculty && $record->isDirty('institution_id')) {
            $record->slug = Config::getAction(Config::ACTION_GENERATE_SLUG, GenerateSlugAction::class)
                ->makeUnique($record->slug, $record, $record->getSlugOptions());
        }

        $record->save();

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
