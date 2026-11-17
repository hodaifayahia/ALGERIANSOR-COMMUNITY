<?php

namespace App\Filament\Shared\Resources\Announcements;

use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Shared\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Shared\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Shared\Resources\Announcements\Pages\ViewAnnouncement;
use App\Filament\Shared\Resources\Announcements\Schemas\AnnouncementForm;
use App\Filament\Shared\Resources\Announcements\Schemas\AnnouncementInfolist;
use App\Filament\Shared\Resources\Announcements\Tables\AnnouncementsTable;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Announcements\AnnouncementService;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Announcements (Phases 5-6 contract §8.2): audience, schedule, priority, attachments and the read report. Shared by /admin (Shield permissions, institution scope) and
 * /teacher (rule-based: only the records the teacher owns, through getEloquentQuery() and AnnouncementPolicy), registered
 * explicitly in both panel providers (ADR P56-A). Owner: p5-announcements (core stub).
 */
class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $slug = 'manage/announcements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.announcement.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.announcement.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::isTeacherPanel() ? null : NavigationGroup::Communication;
    }

    public static function getNavigationSort(): ?int
    {
        return static::isTeacherPanel() ? 9 : 10;
    }

    public static function getNavigationLabel(): string
    {
        return static::isTeacherPanel() ? __('navigation.pages.my_announcements') : static::getPluralModelLabel();
    }

    /**
     * Teachers see only their own records; administrators the records of their institution scope.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (static::isTeacherPanel()) {
            $query->where($query->qualifyColumn('author_id'), Filament::auth()->id() ?? 0);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return AnnouncementForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AnnouncementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnnouncementsTable::configure($table);
    }

    /**
     * Deletes through AnnouncementService::delete() (soft delete, authorised again there).
     */
    public static function deleteAction(DeleteAction $action): DeleteAction
    {
        return $action->using(function (Announcement $record): bool {
            $user = Filament::auth()->user();
            abort_unless($user instanceof User, 403);

            app(AnnouncementService::class)->delete($user, $record);

            return true;
        });
    }

    /**
     * Runs a service write and reports its validation errors on the form fields (`data.<field>`).
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $write
     * @return TResult
     *
     * @throws ValidationException
     */
    public static function withFormErrors(Closure $write): mixed
    {
        try {
            return $write();
        } catch (ValidationException $exception) {
            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                $errors['data.'.Str::before($field, '.')] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'view' => ViewAnnouncement::route('/{record}'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }

    protected static function isTeacherPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'teacher';
    }
}
