<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Enums\HeroExperimentMode;
use App\Filament\Admin\Pages\ConversionFunnel;
use App\Filament\Navigation\NavigationGroup;
use App\Models\SiteImage;
use App\Settings\PublicSiteSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

/**
 * Public site settings (contract §2.6, §9.2): SEO defaults (the default Open Graph image is the `og.default` site
 * image, linked from here), search engine indexing, first-party analytics, the hero A/B experiment, the Google Play
 * link and the footer texts. Access: `View:ManagePublicSiteSettings` (fail closed, AsrSettingsPage).
 */
class ManagePublicSiteSettings extends AsrSettingsPage
{
    /** Hosts accepted for the Google Play link. */
    public const array PLAY_STORE_HOSTS = ['play.google.com'];

    protected static string $settings = PublicSiteSettings::class;

    protected static ?string $slug = 'settings/public-site';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 90;

    protected static function pageKey(): string
    {
        return 'public_site';
    }

    protected static function translatableProperties(): array
    {
        return ['default_meta_description', 'footer_about', 'footer_partnership'];
    }

    public static function getNavigationLabel(): string
    {
        return __('analytics.settings.navigation');
    }

    public function getTitle(): string
    {
        return __('analytics.settings.title');
    }

    public function getSubheading(): string
    {
        return __('analytics.settings.subheading');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('analytics.settings.sections.seo.heading'))
                ->description(__('analytics.settings.sections.seo.description'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->key('seo', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    $this->translatableFieldset('default_meta_description', __('analytics.settings.fields.default_meta_description'), 160, isMultiline: true),
                    Toggle::make('indexable')
                        ->label(__('analytics.settings.fields.indexable'))
                        ->helperText(__('analytics.settings.helpers.indexable')),
                    Actions::make([
                        Action::make('editDefaultOgImage')
                            ->label(__('analytics.settings.actions.default_og_image'))
                            ->icon(Heroicon::OutlinedPhoto)
                            ->link()
                            ->url(fn (): ?string => self::defaultOgImageUrl())
                            ->visible(fn (): bool => self::defaultOgImageUrl() !== null),
                    ]),
                ]),

            Section::make(__('analytics.settings.sections.analytics.heading'))
                ->description(__('analytics.settings.sections.analytics.description'))
                ->icon(Heroicon::OutlinedChartBar)
                ->key('analytics', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('analytics_enabled')
                        ->label(__('analytics.settings.fields.analytics_enabled'))
                        ->helperText(__('analytics.settings.helpers.analytics_enabled')),
                ]),

            Section::make(__('analytics.settings.sections.experiment.heading'))
                ->description(__('analytics.settings.sections.experiment.description'))
                ->icon(Heroicon::OutlinedBeaker)
                ->key('experiment', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Select::make('hero_experiment_mode')
                        ->label(__('analytics.settings.fields.hero_experiment_mode'))
                        ->helperText(__('analytics.settings.helpers.hero_experiment_mode'))
                        ->options(collect(HeroExperimentMode::cases())
                            ->mapWithKeys(fn (HeroExperimentMode $mode): array => [$mode->value => (string) $mode->getLabel()])
                            ->all())
                        ->required()
                        ->native(false),
                    Radio::make('hero_active_variant')
                        ->label(__('analytics.settings.fields.hero_active_variant'))
                        ->helperText(__('analytics.settings.helpers.hero_active_variant'))
                        ->options([
                            'a' => __('analytics.settings.variants.a'),
                            'b' => __('analytics.settings.variants.b'),
                        ])
                        ->required()
                        ->inline(),
                    Actions::make([
                        Action::make('openFunnel')
                            ->label(__('analytics.settings.actions.funnel'))
                            ->icon(Heroicon::OutlinedPresentationChartLine)
                            ->link()
                            ->url(fn (): string => ConversionFunnel::getUrl())
                            ->visible(fn (): bool => ConversionFunnel::canAccess()),
                    ])->columnSpanFull(),
                ]),

            Section::make(__('analytics.settings.sections.app.heading'))
                ->description(__('analytics.settings.sections.app.description'))
                ->icon(Heroicon::OutlinedDevicePhoneMobile)
                ->key('app', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('play_store_url')
                        ->label(__('analytics.settings.fields.play_store_url'))
                        ->placeholder('https://play.google.com/store/apps/details?id=…')
                        ->url()
                        ->rule('url:http,https')
                        ->maxLength(255)
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (! is_string($value) || trim($value) === '' || self::isPlayStoreUrl($value)) {
                                return;
                            }

                            $fail(__('analytics.settings.validation.play_store_host'));
                        }),
                ]),

            Section::make(__('analytics.settings.sections.footer.heading'))
                ->description(__('analytics.settings.sections.footer.description'))
                ->icon(Heroicon::OutlinedRectangleGroup)
                ->key('footer', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    $this->translatableFieldset('footer_about', __('analytics.settings.fields.footer_about'), 500, isMultiline: true),
                    $this->translatableFieldset('footer_partnership', __('analytics.settings.fields.footer_partnership'), 500, isMultiline: true),
                ]),
        ]);
    }

    /**
     * Whether a link is an http(s) URL on Google Play (no credentials in the URL).
     */
    public static function isPlayStoreUrl(string $url): bool
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || isset($parts['user'])) {
            return false;
        }

        return in_array(strtolower($parts['host'] ?? ''), self::PLAY_STORE_HOSTS, true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        $data['play_store_url'] = static::blankToNull($data['play_store_url'] ?? null);
        $data['hero_active_variant'] = in_array($data['hero_active_variant'] ?? null, ['a', 'b'], true) ? $data['hero_active_variant'] : 'a';

        return $data;
    }

    /**
     * Edit page of the `og.default` site image (site images resource), when that resource is available.
     */
    protected static function defaultOgImageUrl(): ?string
    {
        $resource = 'App\\Filament\\Admin\\Resources\\SiteImages\\SiteImageResource';

        if (! class_exists($resource)) {
            return null;
        }

        try {
            $image = SiteImage::forKey('og.default');

            return $image !== null && $resource::canEdit($image)
                ? $resource::getUrl('edit', ['record' => $image])
                : null;
        } catch (Throwable) {
            return null;
        }
    }
}
