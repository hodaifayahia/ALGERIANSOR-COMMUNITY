<?php

namespace App\Filament\Admin\Resources\AppReleases;

use App\Enums\AppReleaseStatus;
use App\Filament\Admin\Resources\AppReleases\Pages\CreateAppRelease;
use App\Filament\Admin\Resources\AppReleases\Pages\EditAppRelease;
use App\Filament\Admin\Resources\AppReleases\Pages\ListAppReleases;
use App\Filament\Admin\Resources\AppReleases\Schemas\AppReleaseForm;
use App\Filament\Admin\Resources\AppReleases\Tables\AppReleasesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\AppRelease;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Android app releases (contract §2.2, §9.2): APK upload on the private disk (four accepted MIME types, `.apk`
 * extension, ZipArchive check of AndroidManifest.xml and classes.dex, at most `asr.uploads.apk_max_kb`), size and
 * SHA-256 computed on save, Publish / Withdraw, delete only drafts (AppReleasePolicy). The highest published version
 * with an APK is offered on /app and by `GET /app/download`. Platform-level (ADR P3-L).
 */
class AppReleaseResource extends Resource
{
    protected static ?string $model = AppRelease::class;

    protected static ?string $slug = 'app-releases';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::DevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 80;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationLabel(): string
    {
        return __('pages.app_releases.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('pages.app_releases.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pages.app_releases.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof AppRelease
            ? __('pages.app_releases.record_title', ['version' => $record->version_name, 'code' => $record->version_code])
            : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return AppReleaseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AppReleasesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppReleases::route('/'),
            'create' => CreateAppRelease::route('/create'),
            'edit' => EditAppRelease::route('/{record}/edit'),
        ];
    }

    /**
     * Publish a draft or withdrawn release that has an APK (AppReleasePolicy::publish).
     */
    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label(__('pages.app_releases.actions.publish'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(__('pages.app_releases.confirm.publish'))
            ->authorize(fn (AppRelease $record): bool => Gate::allows('publish', $record))
            ->action(function (AppRelease $record): void {
                $record->forceFill([
                    'status' => AppReleaseStatus::Published,
                    'published_at' => now(),
                ])->save();

                Notification::make()->title(__('pages.app_releases.notifications.published'))->success()->send();
            });
    }

    /**
     * Withdraw a published release: it disappears from /app and the download (AppReleasePolicy::withdraw).
     */
    public static function withdrawAction(): Action
    {
        return Action::make('withdraw')
            ->label(__('pages.app_releases.actions.withdraw'))
            ->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('pages.app_releases.confirm.withdraw'))
            ->authorize(fn (AppRelease $record): bool => Gate::allows('withdraw', $record))
            ->action(function (AppRelease $record): void {
                $record->forceFill(['status' => AppReleaseStatus::Withdrawn])->save();

                Notification::make()->title(__('pages.app_releases.notifications.withdrawn'))->success()->send();
            });
    }
}
