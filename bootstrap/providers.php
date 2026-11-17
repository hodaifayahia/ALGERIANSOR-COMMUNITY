<?php

use App\Providers\AdministrationServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\BrandingServiceProvider;
use App\Providers\CampusServiceProvider;
use App\Providers\CommunityServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PartnerPanelProvider;
use App\Providers\Filament\StudentPanelProvider;
use App\Providers\Filament\TeacherPanelProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\InstitutionServiceProvider;
use App\Providers\OnboardingServiceProvider;
use App\Providers\OutreachServiceProvider;
use App\Providers\ProjectsServiceProvider;
use App\Providers\PublicSiteServiceProvider;
use App\Providers\QualityServiceProvider;
use App\Providers\SettingsServiceProvider;

return [
    AppServiceProvider::class,
    InstitutionServiceProvider::class,
    AdministrationServiceProvider::class,
    BrandingServiceProvider::class,
    AdminPanelProvider::class,
    StudentPanelProvider::class,
    TeacherPanelProvider::class,
    PartnerPanelProvider::class,
    FortifyServiceProvider::class,
    OnboardingServiceProvider::class,
    SettingsServiceProvider::class,
    PublicSiteServiceProvider::class,
    CommunityServiceProvider::class,
    CampusServiceProvider::class,
    ProjectsServiceProvider::class,
    OutreachServiceProvider::class,
    QualityServiceProvider::class,
];
