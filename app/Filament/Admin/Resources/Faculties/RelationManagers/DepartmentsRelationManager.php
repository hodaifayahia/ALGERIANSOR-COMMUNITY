<?php

namespace App\Filament\Admin\Resources\Faculties\RelationManagers;

use App\Filament\Admin\Resources\Departments\Schemas\DepartmentForm;
use App\Filament\Admin\Resources\Departments\Tables\DepartmentsTable;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Departments of the faculty: created here with the faculty already set. Read-only on the view page.
 */
class DepartmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'departments';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedRectangleGroup;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('models.department.plural');
    }

    public function form(Schema $schema): Schema
    {
        return DepartmentForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return DepartmentsTable::configure($table)
            ->modelLabel(__('models.department.singular'))
            ->pluralModelLabel(__('models.department.plural'))
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
