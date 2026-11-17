<?php

namespace App\Filament\Shared\Resources\Announcements\Schemas;

use App\Enums\AcademicLevel;
use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Space;
use App\Rules\RichTextMaxLength;
use App\Support\Announcements\AnnouncementService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Form of AnnouncementResource (Phases 5-6 contract §8.2): content, audience (dependent fields), schedule and private
 * attachments. National administrators choose the institution (blank = national, on creation only); teachers target
 * one of the spaces they moderate. The audience is locked once the announcement was sent. AnnouncementService
 * validates everything again on save.
 */
class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        $maxFiles = (int) config('asr.announcements.attachments_max_files', 5);
        $maxKilobytes = (int) config('asr.announcements.attachment_max_kb', 10240);

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('announcements.admin.sections.content'))
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        InstitutionFields::select()
                            ->default(fn (): ?int => InstitutionFields::currentId())
                            ->placeholder(__('announcements.admin.fields.national'))
                            ->helperText(__('announcements.admin.fields.institution_help'))
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                self::resetAudience($set);
                            })
                            ->visibleOn('create')
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label(__('models.attributes.title'))
                            ->required()
                            ->maxLength((int) config('asr.announcements.title_max', 160))
                            ->columnSpanFull(),
                        RichEditor::make('body')
                            ->label(__('models.attributes.body'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['blockquote', 'bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->fileAttachments(false)
                            ->required()
                            ->rules([new RichTextMaxLength((int) config('asr.announcements.body_max', 20000))])
                            ->columnSpanFull(),
                        Select::make('priority')
                            ->label(__('models.attributes.priority'))
                            ->options(AnnouncementPriority::class)
                            ->default(AnnouncementPriority::Normal)
                            ->required()
                            ->native(false)
                            ->helperText(__('announcements.admin.fields.priority_help')),
                        Toggle::make('requires_acknowledgement')
                            ->label(__('models.attributes.requires_acknowledgement'))
                            ->helperText(__('announcements.admin.fields.requires_acknowledgement_help'))
                            ->inline(false),
                    ]),
                Section::make(__('announcements.admin.sections.audience'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->description(fn (?Announcement $record): ?string => self::isLocked($record)
                        ? __('announcements.admin.fields.audience_locked')
                        : (self::asTeacher() ? __('announcements.admin.fields.teacher_audience_help') : null))
                    ->columns(['default' => 1, 'sm' => 2])
                    ->disabled(fn (?Announcement $record): bool => self::isLocked($record))
                    ->schema([
                        Select::make('audience')
                            ->label(__('models.attributes.audience'))
                            ->options(fn (Get $get, ?Announcement $record): array => self::audienceOptions($get, $record))
                            ->default(fn (): string => self::asTeacher() ? AnnouncementAudience::Space->value : AnnouncementAudience::All->value)
                            ->required()
                            ->native(false)
                            ->live()
                            ->columnSpanFull(),
                        Select::make('audience_roles')
                            ->label(__('models.attributes.audience_roles'))
                            ->options(Role::class)
                            ->multiple()
                            ->required()
                            ->native(false)
                            ->visible(fn (Get $get): bool => self::audience($get) === AnnouncementAudience::Role)
                            ->columnSpanFull(),
                        Select::make('faculty_id')
                            ->label(__('models.attributes.faculty'))
                            ->options(fn (Get $get, ?Announcement $record): array => self::facultyOptions(self::institutionId($get, $record)))
                            ->required(fn (Get $get): bool => self::audience($get) === AnnouncementAudience::Faculty)
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('department_id', null))
                            ->visible(fn (Get $get): bool => in_array(self::audience($get), [AnnouncementAudience::Faculty, AnnouncementAudience::Department], true)),
                        Select::make('department_id')
                            ->label(__('models.attributes.department'))
                            ->options(fn (Get $get, ?Announcement $record): array => self::departmentOptions(self::institutionId($get, $record), $get('faculty_id')))
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->visible(fn (Get $get): bool => self::audience($get) === AnnouncementAudience::Department),
                        Select::make('audience_levels')
                            ->label(__('models.attributes.audience_levels'))
                            ->options(AcademicLevel::class)
                            ->multiple()
                            ->required()
                            ->native(false)
                            ->visible(fn (Get $get): bool => self::audience($get) === AnnouncementAudience::Level)
                            ->columnSpanFull(),
                        Select::make('space_id')
                            ->label(__('models.attributes.space'))
                            ->options(fn (Get $get, ?Announcement $record): array => self::spaceOptions(self::institutionId($get, $record)))
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->visible(fn (Get $get): bool => self::audience($get) === AnnouncementAudience::Space)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('announcements.admin.sections.schedule'))
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        DateTimePicker::make('publish_at')
                            ->label(__('models.attributes.publish_at'))
                            ->seconds(false)
                            ->native(false)
                            ->helperText(__('announcements.admin.fields.publish_at_help')),
                        DateTimePicker::make('expires_at')
                            ->label(__('models.attributes.expires_at'))
                            ->seconds(false)
                            ->native(false)
                            ->helperText(__('announcements.admin.fields.expires_at_help')),
                    ]),
                Section::make(__('announcements.admin.sections.attachments'))
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('attachments')
                            ->label(__('models.attributes.attachments'))
                            ->collection(Announcement::ATTACHMENTS_COLLECTION)
                            ->disk('local')
                            ->visibility('private')
                            ->multiple()
                            ->maxFiles($maxFiles)
                            ->maxSize($maxKilobytes)
                            ->acceptedFileTypes(Announcement::attachmentMimeTypes())
                            ->helperText(__('announcements.admin.fields.attachments_help', [
                                'count' => $maxFiles,
                                'size' => (int) round($maxKilobytes / 1024),
                            ])),
                    ]),
            ]);
    }

    /**
     * Teachers write without the permission (ADR P56-B): their audience is one of the spaces they moderate.
     */
    public static function asTeacher(): bool
    {
        $actor = InstitutionFields::actor();

        return $actor !== null && ! $actor->checkPermissionTo('Create:Announcement');
    }

    /**
     * The institution of the announcement: the record's, the national administrator's choice (null = national) or
     * the actor's own.
     */
    public static function institutionId(Get $get, ?Announcement $record): ?int
    {
        if ($record?->exists) {
            return $record->institution_id;
        }

        if (! self::asTeacher() && InstitutionFields::actorIsNational()) {
            return InstitutionFields::resolve($get('institution_id'));
        }

        return InstitutionFields::actor()?->institution_id;
    }

    /**
     * @return array<string, string>
     */
    private static function audienceOptions(Get $get, ?Announcement $record): array
    {
        $audiences = $record?->exists && $record->notified_at !== null
            ? AnnouncementAudience::cases()
            : AnnouncementService::audiencesFor(self::asTeacher(), self::institutionId($get, $record) === null);

        $options = [];

        foreach ($audiences as $audience) {
            $options[$audience->value] = (string) $audience->getLabel();
        }

        return $options;
    }

    private static function audience(Get $get): ?AnnouncementAudience
    {
        $state = $get('audience');

        return $state instanceof AnnouncementAudience ? $state : AnnouncementAudience::tryFrom(is_string($state) ? $state : '');
    }

    private static function isLocked(?Announcement $record): bool
    {
        return $record?->exists === true && $record->notified_at !== null;
    }

    private static function resetAudience(Set $set): void
    {
        $set('audience', AnnouncementAudience::All->value);
        $set('faculty_id', null);
        $set('department_id', null);
        $set('space_id', null);
    }

    /**
     * @return array<int, string>
     */
    private static function facultyOptions(?int $institutionId): array
    {
        if ($institutionId === null) {
            return [];
        }

        return Faculty::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Faculty $faculty): array => [(int) $faculty->getKey() => (string) $faculty->name])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function departmentOptions(?int $institutionId, mixed $facultyId): array
    {
        if ($institutionId === null) {
            return [];
        }

        return Department::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->when(is_numeric($facultyId), fn ($query) => $query->where('faculty_id', (int) $facultyId))
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Department $department): array => [(int) $department->getKey() => (string) $department->name])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function spaceOptions(?int $institutionId): array
    {
        $actor = InstitutionFields::actor();

        if ($actor === null) {
            return [];
        }

        return app(AnnouncementService::class)
            ->targetableSpacesQuery($actor, $institutionId, self::asTeacher())
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Space $space): array => [(int) $space->getKey() => $space->name])
            ->all();
    }
}
