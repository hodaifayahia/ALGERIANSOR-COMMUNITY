<?php

namespace App\Filament\Admin\Resources\Testimonials\Schemas;

use App\Enums\TestimonialAudience;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Organization;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A testimonial: audience and partner organisation, author and quote per language (Arabic required), photo and video,
 * consent (date, photo and video consent, note, signed document) and publication. The status changes only through
 * the review actions; the consent document field exists only for holders of ViewConsent:Testimonial.
 */
class TestimonialForm
{
    /**
     * Hosts accepted for a testimonial video (rendered through the click-to-load YouTube facade only).
     *
     * @var list<string>
     */
    public const array YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'];

    public const int QUOTE_MAX = 1000;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('site-content.testimonials.sections.testimonial'))
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        Select::make('audience')
                            ->label(__('models.attributes.audience'))
                            ->options(TestimonialAudience::class)
                            ->enum(TestimonialAudience::class)
                            ->required()
                            ->native(false),
                        Select::make('organization_id')
                            ->label(__('models.attributes.organization'))
                            ->helperText(__('site-content.testimonials.fields.organization_help'))
                            ->options(fn (): array => self::organizationOptions())
                            ->in(fn (): array => array_keys(self::organizationOptions()))
                            ->searchable()
                            ->native(false),
                    ]),
                Section::make(__('site-content.testimonials.sections.translations'))
                    ->description(__('site-content.testimonials.sections.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('author_name')
                                ->label(__('models.attributes.author_name'))
                                ->required($isRequired)
                                ->maxLength(150),
                            TextInput::make('author_role')
                                ->label(__('models.attributes.author_role'))
                                ->helperText(__('site-content.testimonials.fields.author_role_help'))
                                ->maxLength(150),
                            TextInput::make('context')
                                ->label(__('models.attributes.context'))
                                ->helperText(__('site-content.testimonials.fields.context_help'))
                                ->maxLength(255),
                            Textarea::make('quote')
                                ->label(__('models.attributes.quote'))
                                ->required($isRequired)
                                ->rows(4)
                                ->maxLength(self::QUOTE_MAX),
                        ]),
                    ]),
                Section::make(__('site-content.testimonials.sections.media'))
                    ->icon(Heroicon::OutlinedCamera)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('photo')
                            ->label(__('models.attributes.photo'))
                            ->helperText(__('site-content.testimonials.fields.photo_help', [
                                'size' => (string) round(self::photoMaxKilobytes() / 1024, 1),
                            ]))
                            ->collection(Testimonial::PHOTO_COLLECTION)
                            ->conversion('thumb')
                            ->acceptedFileTypes(Testimonial::publicImageMimeTypes())
                            ->maxSize(self::photoMaxKilobytes()),
                        SectionForm::url('video_url', __('models.attributes.video_url'), self::YOUTUBE_HOSTS)
                            ->url()
                            ->maxLength(255)
                            ->helperText(__('site-content.testimonials.fields.video_help'))
                            ->placeholder('https://www.youtube.com/watch?v=…')
                            ->extraInputAttributes(['dir' => 'ltr']),
                    ]),
                Section::make(__('site-content.testimonials.sections.consent'))
                    ->description(__('site-content.testimonials.sections.consent_help'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        DateTimePicker::make('consent_given_at')
                            ->label(__('models.attributes.consent_given_at'))
                            ->helperText(__('site-content.testimonials.fields.consent_given_at_help'))
                            ->maxDate(now()->addMinute()),
                        Toggle::make('consent_photo')
                            ->label(__('models.attributes.consent_photo'))
                            ->helperText(__('site-content.testimonials.fields.consent_photo_help'))
                            ->default(false)
                            ->inline(false),
                        Toggle::make('consent_video')
                            ->label(__('models.attributes.consent_video'))
                            ->helperText(__('site-content.testimonials.fields.consent_video_help'))
                            ->default(false)
                            ->inline(false),
                        Textarea::make('consent_note')
                            ->label(__('models.attributes.consent_note'))
                            ->helperText(__('site-content.testimonials.fields.consent_note_help'))
                            ->rows(2)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        SpatieMediaLibraryFileUpload::make('consent_document')
                            ->label(__('models.attributes.consent_document'))
                            ->helperText(__('site-content.testimonials.fields.consent_document_help', [
                                'size' => (string) round(self::documentMaxKilobytes() / 1024, 1),
                            ]))
                            ->collection(Testimonial::CONSENT_DOCUMENT_COLLECTION)
                            ->visibility('private')
                            ->acceptedFileTypes(Testimonial::CONSENT_DOCUMENT_MIME_TYPES)
                            ->maxSize(self::documentMaxKilobytes())
                            ->previewable(false)
                            ->visible(fn (?Testimonial $record): bool => self::canViewConsent($record))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('site-content.testimonials.sections.publication'))
                    ->icon(Heroicon::OutlinedEye)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('status')
                            ->label(__('models.attributes.status'))
                            ->state(fn (?Testimonial $record): ?string => $record?->status->getLabel())
                            ->badge()
                            ->color(fn (?Testimonial $record): string => $record?->status->getColor() ?? 'gray')
                            ->helperText(__('site-content.testimonials.fields.status_help'))
                            ->visibleOn('edit'),
                        Toggle::make('is_featured')
                            ->label(__('models.attributes.is_featured'))
                            ->helperText(__('site-content.testimonials.fields.is_featured_help'))
                            ->default(false)
                            ->inline(false),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                        TextEntry::make('rejection_reason')
                            ->label(__('models.attributes.rejection_reason'))
                            ->state(fn (?Testimonial $record): ?string => $record?->rejection_reason)
                            ->visible(fn (?Testimonial $record): bool => filled($record?->rejection_reason))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Whether the signed-in administrator may see and download consent documents (ViewConsent:Testimonial).
     */
    public static function canViewConsent(?Testimonial $record): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return $record !== null
            ? $user->can('viewConsent', $record)
            : $user->checkPermissionTo('ViewConsent:Testimonial');
    }

    /**
     * Partner organisations (national, D11), in the public order.
     *
     * @return array<int, string>
     */
    public static function organizationOptions(): array
    {
        $options = [];

        foreach (Organization::query()->ordered()->get() as $organization) {
            $options[(int) $organization->getKey()] = (string) $organization->name;
        }

        return $options;
    }

    public static function photoMaxKilobytes(): int
    {
        return (int) config('asr.uploads.photo_max_kb');
    }

    public static function documentMaxKilobytes(): int
    {
        return (int) config('asr.uploads.site_image_max_kb');
    }
}
