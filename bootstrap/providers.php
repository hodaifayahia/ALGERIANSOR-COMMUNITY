<?php

use App\Providers\AdministrationServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\BrandingServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\StudentPanelProvider;
use App\Providers\Filament\TeacherPanelProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\OnboardingServiceProvider;
use App\Providers\SettingsServiceProvider;

return [
    AppServiceProvider::class,
    AdministrationServiceProvider::class,
    BrandingServiceProvider::class,
    AdminPanelProvider::class,
    StudentPanelProvider::class,
    TeacherPanelProvider::class,
    FortifyServiceProvider::class,
    OnboardingServiceProvider::class,
    SettingsServiceProvider::class,
];
