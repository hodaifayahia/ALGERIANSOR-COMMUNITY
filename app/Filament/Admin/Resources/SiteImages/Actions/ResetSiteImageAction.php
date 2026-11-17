<?php

namespace App\Filament\Admin\Resources\SiteImages\Actions;

use App\Models\SiteImage;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;

/**
 * "Reset to default": deletes the uploaded image (original and conversions), so the public site shows the default
 * artwork of the catalogue again. Authorized by SiteImagePolicy::update; offered only while an upload exists. The
 * media deletion and the save bump the public content version (ContentVersion listeners).
 */
final class ResetSiteImageAction
{
    public static function make(): Action
    {
        return Action::make('resetToDefault')
            ->label(__('site-content.site_images.actions.reset.label'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('site-content.site_images.actions.reset.modal_heading'))
            ->modalDescription(__('site-content.site_images.actions.reset.modal_description'))
            ->modalSubmitActionLabel(__('site-content.site_images.actions.reset.submit'))
            ->authorize('update')
            ->visible(fn (SiteImage $record): bool => $record->hasMedia(SiteImage::IMAGE_COLLECTION))
            ->action(function (SiteImage $record): void {
                self::reset($record, Filament::auth()->id());
            })
            ->successNotificationTitle(__('site-content.site_images.actions.reset.success'));
    }

    public static function reset(SiteImage $record, int|string|null $userId): void
    {
        $record->clearMediaCollection(SiteImage::IMAGE_COLLECTION);
        $record->forceFill(['updated_by' => $userId])->save();
    }
}
