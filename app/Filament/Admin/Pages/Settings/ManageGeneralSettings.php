<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Settings\GeneralSettings;
use BackedEnum;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Site identity (names and tagline in three languages), contact details, social links, logos and favicon.
 *
 * Logos and the favicon are uploaded to the `public` disk under `brand/` (raster images only: SVG is refused
 * because it can carry scripts). Only the paths already stored can be submitted back (file path tampering
 * protection), and a replaced or removed file is deleted from the disk once the save is committed.
 */
class ManageGeneralSettings extends AsrSettingsPage
{
    public const string ASSET_DISK = 'public';

    public const string ASSET_DIRECTORY = 'brand';

    /**
     * @var list<string>
     */
    public const array ASSET_PROPERTIES = ['logo_light_path', 'logo_dark_path', 'favicon_path'];

    /**
     * @var list<string>
     */
    public const array LOGO_MIME_TYPES = ['image/png', 'image/webp', 'image/jpeg'];

    /**
     * Hosts accepted for each social network link; their subdomains (www., m., …) are accepted too.
     *
     * @var array<string, list<string>>
     */
    public const array SOCIAL_HOSTS = [
        'youtube' => ['youtube.com', 'youtu.be'],
        'facebook' => ['facebook.com', 'fb.com', 'fb.me'],
        'x' => ['x.com', 'twitter.com'],
        'instagram' => ['instagram.com'],
        'tiktok' => ['tiktok.com'],
    ];

    /**
     * @var array<string, Heroicon>
     */
    protected const array SOCIAL_ICONS = [
        'email' => Heroicon::OutlinedEnvelope,
        'youtube' => Heroicon::OutlinedPlayCircle,
        'facebook' => Heroicon::OutlinedUserGroup,
        'x' => Heroicon::OutlinedChatBubbleOvalLeftEllipsis,
        'instagram' => Heroicon::OutlinedCamera,
        'tiktok' => Heroicon::OutlinedMusicalNote,
    ];

    protected static string $settings = GeneralSettings::class;

    protected static ?string $slug = 'settings/general';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 10;

    /**
     * Brand asset paths stored before the current save (set in beforeSave, read in afterSave).
     *
     * @var list<string>
     */
    protected array $assetsBeforeSave = [];

    protected static function pageKey(): string
    {
        return 'general';
    }

    protected static function translatableProperties(): array
    {
        return ['site_name', 'site_short_name', 'tagline', 'address'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('settings.general.sections.identity.heading'))
                ->description(__('settings.general.sections.identity.description'))
                ->icon(Heroicon::OutlinedIdentification)
                ->key('identity', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    $this->translatableFieldset('site_name', __('settings.general.fields.site_name'), 150),
                    $this->translatableFieldset('site_short_name', __('settings.general.fields.site_short_name'), 30),
                    $this->translatableFieldset('tagline', __('settings.general.fields.tagline'), 150),
                ]),

            Section::make(__('settings.general.sections.contact.heading'))
                ->description(__('settings.general.sections.contact.description'))
                ->icon(Heroicon::OutlinedMapPin)
                ->key('contact', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('contact_email')
                        ->label(__('settings.general.fields.contact_email'))
                        ->email()
                        ->maxLength(255)
                        ->prefixIcon(Heroicon::OutlinedEnvelope)
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('contact_phone')
                        ->label(__('settings.general.fields.contact_phone'))
                        ->helperText(__('settings.general.helpers.contact_phone'))
                        ->tel()
                        ->maxLength(30)
                        ->prefixIcon(Heroicon::OutlinedPhone)
                        ->extraInputAttributes(['dir' => 'ltr']),
                    $this->translatableFieldset('address', __('settings.general.fields.address'), 255, isMultiline: true)
                        ->columnSpanFull(),
                ]),

            Section::make(__('settings.general.sections.social.heading'))
                ->description(__('settings.general.sections.social.description'))
                ->icon(Heroicon::OutlinedLink)
                ->key('social', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema(array_map(
                    fn (string $network): TextInput => $this->socialLinkInput($network),
                    GeneralSettings::socialNetworks(),
                )),

            Section::make(__('settings.general.sections.brand_assets.heading'))
                ->description(__('settings.general.sections.brand_assets.description'))
                ->icon(Heroicon::OutlinedPhoto)
                ->key('brand-assets', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 3])
                ->schema([
                    $this->assetUpload('logo_light_path', self::LOGO_MIME_TYPES, 2048)
                        ->rule(Rule::dimensions()->maxWidth(4096)->maxHeight(4096)),
                    $this->assetUpload('logo_dark_path', self::LOGO_MIME_TYPES, 2048)
                        ->rule(Rule::dimensions()->maxWidth(4096)->maxHeight(4096)),
                    $this->assetUpload('favicon_path', ['image/png'], 512)
                        ->imageAspectRatio('1:1')
                        ->rule(Rule::dimensions()->minWidth(32)->minHeight(32)->maxWidth(1024)->maxHeight(1024)),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        $data['contact_email'] = static::blankToNull($data['contact_email'] ?? null);
        $data['contact_phone'] = static::blankToNull($data['contact_phone'] ?? null);

        $links = is_array($data['social_links'] ?? null) ? $data['social_links'] : [];
        $data['social_links'] = [];

        foreach (GeneralSettings::socialNetworks() as $network) {
            $data['social_links'][$network] = static::blankToNull($links[$network] ?? null);
        }

        foreach (self::ASSET_PROPERTIES as $property) {
            $data[$property] = static::blankToNull($data[$property] ?? null);
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $this->assetsBeforeSave = $this->storedAssets();
    }

    /**
     * Deletes the brand files that the save replaced or removed, after the transaction commits.
     */
    protected function afterSave(): void
    {
        $storedAssets = $this->storedAssets();

        $unusedAssets = array_values(array_filter(
            $this->assetsBeforeSave,
            static fn (string $path): bool => ! in_array($path, $storedAssets, true) && static::isManagedAsset($path),
        ));

        if ($unusedAssets === []) {
            return;
        }

        DB::afterCommit(static fn (): bool => Storage::disk(self::ASSET_DISK)->delete($unusedAssets));
    }

    protected function socialLinkInput(string $network): TextInput
    {
        $input = TextInput::make("social_links.{$network}")
            ->label(__("settings.general.social.{$network}"))
            ->maxLength(255)
            ->prefixIcon(self::SOCIAL_ICONS[$network] ?? Heroicon::OutlinedLink)
            ->extraInputAttributes(['dir' => 'ltr']);

        if ($network === 'email') {
            return $input->email();
        }

        return $input
            ->url()
            ->placeholder(__("settings.general.social_placeholders.{$network}"))
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($network): void {
                if (! is_string($value) || trim($value) === '' || static::isAllowedSocialUrl($network, $value)) {
                    return;
                }

                $fail(__('settings.general.validation.social_host', [
                    'network' => __("settings.general.social.{$network}"),
                ]));
            });
    }

    /**
     * Whether a link is an https URL on one of the hosts of the network (no credentials in the URL).
     */
    protected static function isAllowedSocialUrl(string $network, string $url): bool
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || ! isset($parts['host'])) {
            return false;
        }

        $host = strtolower($parts['host']);

        foreach (self::SOCIAL_HOSTS[$network] ?? [] as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, ".{$allowedHost}")) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $mimeTypes
     */
    protected function assetUpload(string $property, array $mimeTypes, int $maxKilobytes): FileUpload
    {
        return FileUpload::make($property)
            ->label(__("settings.general.fields.{$property}"))
            ->helperText(__("settings.general.helpers.{$property}"))
            ->disk(self::ASSET_DISK)
            ->directory(self::ASSET_DIRECTORY)
            ->visibility('public')
            ->acceptedFileTypes($mimeTypes)
            ->maxSize($maxKilobytes)
            ->imagePreviewHeight('120')
            ->openable()
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === $this->storedAsset($property))
            ->validationMessages(['tampered' => __('settings.general.validation.asset_path')]);
    }

    protected function storedAsset(string $property): ?string
    {
        $path = app(GeneralSettings::class)->{$property};

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * @return list<string>
     */
    protected function storedAssets(): array
    {
        $paths = [];

        foreach (self::ASSET_PROPERTIES as $property) {
            $path = $this->storedAsset($property);

            if ($path !== null) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    /**
     * Only files this page uploads (inside `brand/`) are ever deleted.
     */
    protected static function isManagedAsset(string $path): bool
    {
        return str_starts_with($path, self::ASSET_DIRECTORY.'/') && ! str_contains($path, '..');
    }
}
