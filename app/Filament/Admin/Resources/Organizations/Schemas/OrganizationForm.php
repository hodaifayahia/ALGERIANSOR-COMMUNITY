<?php

namespace App\Filament\Admin\Resources\Organizations\Schemas;

use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Organization;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

/**
 * Partner organisation form of the admin panel: classification and publication (type, optional display tier,
 * partnership start, order, active, shown on the public site), names and description in Arabic (required), French
 * and English, contact details, social media links and the logo.
 *
 * The translated names, contact details, social links and logo are shared with the partner's own organisation page
 * (App\Filament\Partner\Pages\OrganizationProfile), which leaves classification and publication read-only.
 */
class OrganizationForm
{
    /**
     * International and landline formats are accepted for organisations (D16, exception to ADR-038).
     */
    public const string PHONE_REGEX = '/^\+?[0-9\s().\-]{6,30}$/';

    /**
     * The attributes a partner may edit on its own organisation.
     *
     * @var list<string>
     */
    public const array PARTNER_EDITABLE = ['name', 'short_name', 'description', 'website', 'email', 'phone', 'city', 'social_links'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('partners.organizations.sections.classification'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->schema([
                        Select::make('type')
                            ->label(__('models.attributes.type'))
                            ->options(OrganizationType::class)
                            ->enum(OrganizationType::class)
                            ->required()
                            ->native(false),
                        Select::make('tier')
                            ->label(__('models.attributes.tier'))
                            ->options(PartnerTier::class)
                            ->enum(PartnerTier::class)
                            ->placeholder(__('partners.organizations.fields.no_tier'))
                            ->helperText(__('partners.organizations.fields.tier_help'))
                            ->native(false),
                        DatePicker::make('partnership_started_at')
                            ->label(__('models.attributes.partnership_started_at'))
                            ->maxDate(now()->addYear()),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->helperText(__('partners.organizations.fields.is_active_help'))
                            ->default(true)
                            ->inline(false),
                        Toggle::make('is_public')
                            ->label(__('models.attributes.is_public'))
                            ->helperText(__('partners.organizations.fields.is_public_help'))
                            ->default(false)
                            ->inline(false),
                    ]),
                Section::make(__('partners.organizations.sections.translations'))
                    ->description(__('partners.organizations.sections.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        static::translationFields(),
                    ]),
                Section::make(__('partners.organizations.sections.contact'))
                    ->icon(Heroicon::OutlinedAtSymbol)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema(static::contactFields()),
                Section::make(__('partners.organizations.sections.social'))
                    ->description(__('partners.organizations.sections.social_help'))
                    ->icon(Heroicon::OutlinedShare)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->collapsible()
                    ->schema(static::socialLinkFields()),
                Section::make(__('partners.organizations.sections.logo'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        static::logoField(),
                    ]),
            ]);
    }

    /**
     * Name (Arabic required), short name and plain-text description, one tab per language.
     */
    public static function translationFields(): Translate
    {
        return Translations::form(fn (string $locale, bool $isRequired): array => [
            TextInput::make('name')
                ->label(__('partners.organizations.fields.name'))
                ->required($isRequired)
                ->maxLength(200),
            TextInput::make('short_name')
                ->label(__('models.attributes.short_name'))
                ->maxLength(120),
            Textarea::make('description')
                ->label(__('models.attributes.description'))
                ->rows(4)
                ->maxLength(2000),
        ]);
    }

    /**
     * @return list<TextInput>
     */
    public static function contactFields(): array
    {
        return [
            TextInput::make('website')
                ->label(__('models.attributes.website'))
                ->url()
                ->rule('url:http,https')
                ->maxLength(255)
                ->placeholder('https://')
                ->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('email')
                ->label(__('partners.organizations.fields.email'))
                ->helperText(__('partners.organizations.fields.email_help'))
                ->email()
                ->maxLength(255)
                ->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('phone')
                ->label(__('models.attributes.phone'))
                ->helperText(__('partners.organizations.fields.phone_help'))
                ->tel()
                ->telRegex(self::PHONE_REGEX)
                ->maxLength(30)
                ->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('city')
                ->label(__('models.attributes.city'))
                ->maxLength(120),
        ];
    }

    /**
     * One https address per network of Organization::SOCIAL_NETWORKS, stored in `social_links`.
     *
     * @return list<TextInput>
     */
    public static function socialLinkFields(): array
    {
        return array_map(
            static fn (string $network): TextInput => TextInput::make("social_links.{$network}")
                ->label(__("partners.organizations.social.{$network}"))
                ->url()
                ->rule('starts_with:https://')
                ->validationMessages(['starts_with' => __('partners.organizations.validation.https')])
                ->maxLength(255)
                ->placeholder('https://')
                ->extraInputAttributes(['dir' => 'ltr']),
            Organization::SOCIAL_NETWORKS,
        );
    }

    /**
     * The logo: JPEG, PNG or WebP (no SVG), original on the private disk, re-encoded public WebP conversions.
     */
    public static function logoField(): SpatieMediaLibraryFileUpload
    {
        $maxKilobytes = (int) config('asr.partners.logo_max_kb');

        return SpatieMediaLibraryFileUpload::make('logo')
            ->label(__('models.attributes.logo'))
            ->helperText(__('partners.organizations.fields.logo_help', [
                'size' => (string) round($maxKilobytes / 1024, 1),
            ]))
            ->collection(Organization::LOGO_COLLECTION)
            ->conversion('thumb')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize($maxKilobytes);
    }

    /**
     * Keeps the filled networks only (known keys, trimmed), or null when none is left.
     *
     * @return array<string, string>|null
     */
    public static function normalizeSocialLinks(mixed $links): ?array
    {
        if (! is_array($links)) {
            return null;
        }

        $normalized = [];

        foreach (Organization::SOCIAL_NETWORKS as $network) {
            $value = trim((string) ($links[$network] ?? ''));

            if ($value !== '') {
                $normalized[$network] = $value;
            }
        }

        return $normalized === [] ? null : $normalized;
    }
}
