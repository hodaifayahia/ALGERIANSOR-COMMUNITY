<?php

namespace App\Filament\Admin\Resources\Institutions\Schemas;

use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Institution;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Institution form (contract §7.1): identification and visibility (national administrators only), the name, short
 * name and city in Arabic (required), French and English, the website and logo, then the registration rules
 * (ADR-043). The URL slug is generated once from the French name and never changes. Restricting sign-ups to the
 * institution's e-mail domains requires at least one domain (otherwise every sign-up would be refused).
 *
 * The national-only fields are disabled for institution administrators (so they are neither saved nor shown as
 * editable) and EditInstitution drops them server-side, so forged Livewire state cannot change them either.
 */
class InstitutionForm
{
    /**
     * Settings only national administrators change (contract §5.3).
     *
     * @var list<string>
     */
    public const array NATIONAL_ONLY_FIELDS = ['code', 'email_domains', 'restrict_email_domains', 'is_active', 'sort_order'];

    /**
     * A bare domain: labels of letters, digits and inner hyphens separated by dots, at least two labels.
     */
    public const string DOMAIN_PATTERN = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i';

    public const string CODE_PATTERN = '/^[A-Za-z0-9_-]+$/';

    public static function configure(Schema $schema): Schema
    {
        $isNotNational = static fn (): bool => ! InstitutionResource::actorIsNational();

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('institutions.sections.identity'))
                    ->description(fn (): ?string => InstitutionResource::actorIsNational() ? null : __('institutions.fields.national_only'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextInput::make('code')
                            ->label(__('models.attributes.code'))
                            ->required()
                            ->maxLength(20)
                            ->rule(static fn (?Institution $record): Closure => static::codeRule($record))
                            ->dehydrateStateUsing(static fn (?string $state): string => Str::upper(trim((string) $state)))
                            ->helperText(__('institutions.fields.code_help'))
                            ->extraInputAttributes(['dir' => 'ltr', 'class' => 'uppercase'])
                            ->disabled($isNotNational),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->helperText(__('institutions.fields.sort_order_help'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required()
                            ->disabled($isNotNational),
                        Toggle::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->helperText(__('institutions.fields.is_active_help'))
                            ->default(true)
                            ->inline(false)
                            ->disabled($isNotNational),
                    ]),
                Section::make(__('institutions.sections.translations'))
                    ->description(__('institutions.fields.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('name')
                                ->label(__('institutions.fields.name'))
                                ->required($isRequired)
                                ->maxLength(255),
                            TextInput::make('short_name')
                                ->label(__('models.attributes.short_name'))
                                ->maxLength(120),
                            TextInput::make('city')
                                ->label(__('models.attributes.city'))
                                ->maxLength(120),
                        ]),
                    ]),
                Section::make(__('institutions.sections.presentation'))
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('website')
                            ->label(__('models.attributes.website'))
                            ->helperText(__('institutions.fields.website_help'))
                            ->url()
                            ->rule('url:http,https')
                            ->maxLength(255)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        static::logoComponent(),
                    ]),
                Section::make(__('institutions.sections.registration'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TagsInput::make('email_domains')
                            ->label(__('models.attributes.email_domains'))
                            ->helperText(__('institutions.fields.email_domains_help'))
                            ->placeholder(__('institutions.fields.email_domains_placeholder'))
                            ->splitKeys(['Tab', ' ', ','])
                            ->required(static fn (Get $get): bool => InstitutionResource::actorIsNational() && (bool) $get('restrict_email_domains'))
                            ->validationMessages(['required' => __('institutions.validation.email_domains_required')])
                            ->rule(static fn (?Institution $record): Closure => static::emailDomainsRule($record))
                            ->dehydrateStateUsing(static fn (mixed $state): array => static::normalizeDomains($state))
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->columnSpanFull()
                            ->disabled($isNotNational),
                        Toggle::make('restrict_email_domains')
                            ->label(__('models.attributes.restrict_email_domains'))
                            ->helperText(__('institutions.fields.restrict_email_domains_help'))
                            ->default(false)
                            ->disabled($isNotNational),
                        Toggle::make('registration_open')
                            ->label(__('models.attributes.registration_open'))
                            ->helperText(__('institutions.fields.registration_open_help'))
                            ->default(true),
                        Toggle::make('teachers_require_approval')
                            ->label(__('models.attributes.teachers_require_approval'))
                            ->helperText(__('institutions.fields.teachers_require_approval_help'))
                            ->default(true),
                        Toggle::make('staff_require_approval')
                            ->label(__('models.attributes.staff_require_approval'))
                            ->helperText(__('institutions.fields.staff_require_approval_help'))
                            ->default(false),
                    ]),
            ]);
    }

    /**
     * Single logo in the `logo` collection: the original stays on the private disk (collection settings), the
     * preview shows the re-encoded WebP `thumb` conversion. No SVG (script risk).
     */
    public static function logoComponent(): SpatieMediaLibraryFileUpload
    {
        $maxKilobytes = (int) config('asr.institutions.logo_max_kb');

        return SpatieMediaLibraryFileUpload::make('logo')
            ->label(__('models.attributes.logo'))
            ->helperText(__('institutions.fields.logo_help', [
                'size' => (string) round($maxKilobytes / 1024, 1),
            ]))
            ->collection(Institution::LOGO_COLLECTION)
            ->conversion('thumb')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize($maxKilobytes);
    }

    /**
     * Lower-cased bare domains without `@`, duplicates removed.
     *
     * @return list<string>
     */
    public static function normalizeDomains(mixed $state): array
    {
        $domains = [];

        foreach (is_array($state) ? $state : [] as $domain) {
            $domain = Str::lower(trim((string) $domain));

            if ($domain !== '') {
                $domains[] = $domain;
            }
        }

        return array_values(array_unique($domains));
    }

    /**
     * Codes are stored in capitals and unique across every institution (unscoped, case-insensitive).
     */
    protected static function codeRule(?Institution $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $code = trim((string) $value);

            if (preg_match(self::CODE_PATTERN, $code) !== 1) {
                $fail(__('institutions.validation.code_format'));

                return;
            }

            $isTaken = Institution::withoutGlobalScopes()
                ->when($record !== null, fn ($query) => $query->whereKeyNot($record?->getKey()))
                ->where('code', Str::upper($code))
                ->exists();

            if ($isTaken) {
                $fail(__('institutions.validation.code_taken'));
            }
        };
    }

    /**
     * Each domain is a bare domain (no `@`, no wildcard) that no other institution owns (D6), compared lower-cased
     * over every institution (unscoped on purpose: uniqueness is platform-wide).
     */
    protected static function emailDomainsRule(?Institution $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $submitted = is_array($value) ? $value : [];

            foreach ($submitted as $domain) {
                $domain = trim((string) $domain);

                if (preg_match(self::DOMAIN_PATTERN, $domain) !== 1) {
                    $fail(__('institutions.validation.email_domain_format', ['domain' => $domain]));

                    return;
                }
            }

            $domains = static::normalizeDomains($submitted);

            if ($domains === []) {
                return;
            }

            $others = Institution::withoutGlobalScopes()
                ->when($record !== null, fn ($query) => $query->whereKeyNot($record?->getKey()))
                ->whereNotNull('email_domains')
                ->get();

            foreach ($others as $other) {
                $claimed = array_intersect($domains, $other->normalizedEmailDomains());

                if ($claimed !== []) {
                    $fail(__('institutions.validation.email_domain_taken', [
                        'domain' => reset($claimed),
                        'institution' => $other->name,
                    ]));

                    return;
                }
            }
        };
    }
}
