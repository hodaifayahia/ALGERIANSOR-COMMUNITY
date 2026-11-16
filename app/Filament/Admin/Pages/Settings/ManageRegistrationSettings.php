<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Settings\RegistrationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Platform-wide sign-up switch. The registration rules (e-mail domains, domain restriction, open/closed
 * registrations, approval of teachers and staff) belong to each institution since Phase 2 (ADR-043): a second
 * section explains it and links to the institutions resource for those who may open it.
 */
class ManageRegistrationSettings extends AsrSettingsPage
{
    protected static string $settings = RegistrationSettings::class;

    protected static ?string $slug = 'settings/registration';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 40;

    protected static function pageKey(): string
    {
        return 'registration';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('settings.registration.sections.access.heading'))
                ->description(__('settings.registration.sections.access.description'))
                ->icon(Heroicon::OutlinedLockOpen)
                ->key('access', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('registration_open')
                        ->label(__('settings.registration.fields.registration_open.label'))
                        ->helperText(__('settings.registration.fields.registration_open.helper')),
                ]),

            Section::make(__('settings.registration.sections.institutions.heading'))
                ->description(__('settings.registration.sections.institutions.description'))
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->key('institutions', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Actions::make([
                        Action::make('manageInstitutions')
                            ->label(__('settings.registration.actions.manage_institutions'))
                            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                            ->color('gray')
                            ->url(fn (): string => InstitutionResource::getUrl())
                            ->visible(fn (): bool => InstitutionResource::canViewAny()),
                    ]),
                ]),
        ]);
    }
}
