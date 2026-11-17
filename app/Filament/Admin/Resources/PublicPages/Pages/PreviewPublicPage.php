<?php

namespace App\Filament\Admin\Resources\PublicPages\Pages;

use App\Enums\Locale;
use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Models\PublicPage;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

/**
 * Admin preview of a public page (contract §9.2): an iframe of the signed preview route (`public.preview`, valid
 * 60 minutes, auth + `update` on the page) with switchers for the locale (ar/fr/en), the width (360/768/1280 px) and the
 * hero variant (a/b). The preview renders hidden sections (flagged), the "to fill" badges and admin hints, uncached.
 */
class PreviewPublicPage extends Page
{
    use InteractsWithRecord;

    /**
     * @var list<int>
     */
    public const array WIDTHS = [360, 768, 1280];

    /**
     * @var list<string>
     */
    public const array VARIANTS = ['a', 'b'];

    public const int LINK_MINUTES = 60;

    protected static string $resource = PublicPageResource::class;

    protected string $view = 'filament.admin.public-pages.preview';

    public string $previewLocale = 'ar';

    public int $previewWidth = 1280;

    public string $previewVariant = 'a';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(Gate::allows('update', $this->getRecord()), 403);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof PublicPage ? Gate::allows('update', $record) : parent::canAccess($parameters);
    }

    public function getTitle(): string|Htmlable
    {
        return __('pages.preview.title', ['page' => $this->publicPage()->key->getLabel()]);
    }

    public function getBreadcrumb(): string
    {
        return __('pages.resource.actions.preview');
    }

    public function setPreviewLocale(string $locale): void
    {
        $this->previewLocale = Locale::tryFrom($locale)->value ?? Locale::default()->value;
    }

    public function setPreviewWidth(int $width): void
    {
        $this->previewWidth = in_array($width, self::WIDTHS, true) ? $width : 1280;
    }

    public function setPreviewVariant(string $variant): void
    {
        $this->previewVariant = in_array($variant, self::VARIANTS, true) ? $variant : 'a';
    }

    /**
     * The signed preview URL of the current locale and variant.
     */
    public function previewUrl(): string
    {
        return self::signedUrl($this->publicPage(), Locale::tryFrom($this->previewLocale) ?? Locale::default(), $this->previewVariant);
    }

    public static function signedUrl(PublicPage $page, Locale $locale, string $variant = 'a'): string
    {
        return URL::temporarySignedRoute('public.preview', now()->addMinutes(self::LINK_MINUTES), [
            'page' => $page->key->value,
            'locale' => $locale->value,
            'variant' => in_array($variant, self::VARIANTS, true) ? $variant : 'a',
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function locales(): array
    {
        $locales = [];

        foreach (Locale::cases() as $locale) {
            $locales[$locale->value] = $locale->getLabel();
        }

        return $locales;
    }

    /**
     * @return array<int, string>
     */
    public function widths(): array
    {
        $widths = [];

        foreach (self::WIDTHS as $width) {
            $widths[$width] = __('pages.preview.widths.'.$width);
        }

        return $widths;
    }

    /**
     * @return array<string, string>
     */
    public function variants(): array
    {
        $variants = [];

        foreach (self::VARIANTS as $variant) {
            $variants[$variant] = __('pages.preview.variants.'.$variant);
        }

        return $variants;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label(__('pages.preview.back_to_edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->url(fn (): string => PublicPageResource::getUrl('edit', ['record' => $this->publicPage()])),
            Action::make('open')
                ->label(__('pages.preview.open'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (): string => $this->previewUrl(), shouldOpenInNewTab: true),
        ];
    }

    protected function publicPage(): PublicPage
    {
        /** @var PublicPage $page */
        $page = $this->getRecord();

        return $page;
    }
}
