<?php

namespace App\Filament\Admin\Resources\PublicPages\Pages;

use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Filament\Admin\Resources\PublicPages\Schemas\PublicPageForm;
use App\Models\PublicPage;
use App\Support\PublicSite\LocalizedUrl;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * The SEO metadata of a public page (per-locale title and description, Open Graph image, indexing switch) and,
 * below it, its sections (SectionsRelationManager). No delete action: pages are seeded.
 */
class EditPublicPage extends EditRecord
{
    protected static string $resource = PublicPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('pages.resource.actions.preview'))
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (PublicPage $record): string => PublicPageResource::getUrl('preview', ['record' => $record])),
            Action::make('open')
                ->label(__('pages.resource.actions.open'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (PublicPage $record): string => LocalizedUrl::page($record->key), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (['meta_title', 'meta_description'] as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $data[$attribute] = PublicPageForm::translations($data[$attribute]);
            }
        }

        $data['updated_by'] = Auth::id();

        return $data;
    }
}
