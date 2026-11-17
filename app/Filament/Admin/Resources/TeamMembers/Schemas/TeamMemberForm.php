<?php

namespace App\Filament\Admin\Resources\TeamMembers\Schemas;

use App\Enums\TeamGroup;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\TeamMember;
use App\Support\PublicSite\Sections\Presenters\TeamPresenter;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A team member: group, names in Arabic and Latin script, LinkedIn link (linkedin.com only), role and short bio per
 * language (Arabic role required), photo consent and the photo (offered only once consent is recorded), publication
 * and order.
 */
class TeamMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('site-content.team.sections.identity'))
                    ->icon(Heroicon::OutlinedIdentification)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        Select::make('group')
                            ->label(__('models.attributes.group'))
                            ->options(TeamGroup::class)
                            ->enum(TeamGroup::class)
                            ->required()
                            ->native(false),
                        SectionForm::url('linkedin_url', __('models.attributes.linkedin_url'), TeamPresenter::LINKEDIN_HOSTS)
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.linkedin.com/in/…')
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('name_ar')
                            ->label(__('models.attributes.name_ar'))
                            ->required()
                            ->maxLength(150)
                            ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        TextInput::make('name_latin')
                            ->label(__('models.attributes.name_latin'))
                            ->helperText(__('site-content.team.fields.name_latin_help'))
                            ->required()
                            ->maxLength(150)
                            ->extraInputAttributes(['dir' => 'ltr']),
                    ]),
                Section::make(__('site-content.team.sections.translations'))
                    ->description(__('site-content.common.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('role')
                                ->label(__('site-content.team.fields.role'))
                                ->required($isRequired)
                                ->maxLength(150),
                            Textarea::make('bio')
                                ->label(__('models.attributes.bio'))
                                ->rows(3)
                                ->maxLength(1000),
                        ]),
                    ]),
                Section::make(__('site-content.team.sections.photo'))
                    ->description(__('site-content.team.sections.photo_help'))
                    ->icon(Heroicon::OutlinedCamera)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        DateTimePicker::make('photo_consent_at')
                            ->label(__('models.attributes.photo_consent_at'))
                            ->helperText(__('site-content.team.fields.photo_consent_help'))
                            ->maxDate(now()->addMinute())
                            ->live(),
                        SpatieMediaLibraryFileUpload::make('photo')
                            ->label(__('models.attributes.photo'))
                            ->helperText(__('site-content.common.image_help', [
                                'size' => (string) round(self::maxKilobytes() / 1024, 1),
                            ]))
                            ->collection(TeamMember::PHOTO_COLLECTION)
                            ->conversion('thumb')
                            ->acceptedFileTypes(TeamMember::publicImageMimeTypes())
                            ->maxSize(self::maxKilobytes())
                            ->visible(fn (Get $get): bool => filled($get('photo_consent_at'))),
                    ]),
                Section::make(__('site-content.team.sections.publication'))
                    ->icon(Heroicon::OutlinedEye)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        Toggle::make('is_published')
                            ->label(__('models.attributes.is_published'))
                            ->helperText(__('site-content.team.fields.is_published_help'))
                            ->default(false)
                            ->inline(false),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                    ]),
            ]);
    }

    public static function maxKilobytes(): int
    {
        return (int) config('asr.uploads.photo_max_kb');
    }
}
