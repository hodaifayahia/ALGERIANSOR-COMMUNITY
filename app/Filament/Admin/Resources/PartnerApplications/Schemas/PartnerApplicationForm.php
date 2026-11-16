<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Schemas;

use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Filament\Admin\Resources\Organizations\Schemas\OrganizationForm;
use App\Models\PartnerApplication;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/**
 * Typo fixes on a pending application (PartnerApplicationPolicy::update): organisation name, type, website and city,
 * contact names, position, e-mail and phone. Interests, message and consent are the applicant's own statements
 * and stay as submitted; status and review columns are written by the review actions only.
 */
class PartnerApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('partners.applications.sections.organization'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextInput::make('organization_name')
                            ->label(__('models.attributes.organization_name'))
                            ->required()
                            ->minLength(2)
                            ->maxLength(200),
                        Select::make('organization_type')
                            ->label(__('models.attributes.organization_type'))
                            ->options(OrganizationType::class)
                            ->enum(OrganizationType::class)
                            ->required()
                            ->native(false),
                        TextInput::make('website')
                            ->label(__('models.attributes.website'))
                            ->url()
                            ->rule('url:http,https')
                            ->maxLength(255)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('city')
                            ->label(__('models.attributes.city'))
                            ->maxLength(120),
                    ]),
                Section::make(__('partners.applications.sections.contact'))
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextInput::make('contact_name')
                            ->label(__('models.attributes.contact_name'))
                            ->required()
                            ->minLength(3)
                            ->maxLength(150),
                        TextInput::make('contact_name_ar')
                            ->label(__('models.attributes.contact_name_ar'))
                            ->minLength(3)
                            ->maxLength(150)
                            ->regex('/^[\p{Arabic}\s\'\-.]+$/u')
                            ->validationMessages(['regex' => __('partners.applications.validation.arabic_name')])
                            ->extraInputAttributes(['lang' => 'ar', 'dir' => 'rtl']),
                        TextInput::make('contact_role')
                            ->label(__('models.attributes.contact_role'))
                            ->maxLength(120),
                        TextInput::make('contact_email')
                            ->label(__('models.attributes.contact_email'))
                            ->required()
                            ->email()
                            ->rule('email:rfc')
                            ->maxLength(255)
                            ->dehydrateStateUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
                            ->unique(
                                table: PartnerApplication::class,
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule
                                    ->where('status', PartnerApplicationStatus::Pending->value)
                                    ->whereNull('deleted_at'),
                            )
                            ->validationMessages(['unique' => __('partners.applications.validation.email_pending')])
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('contact_phone')
                            ->label(__('models.attributes.contact_phone'))
                            ->tel()
                            ->telRegex(OrganizationForm::PHONE_REGEX)
                            ->maxLength(30)
                            ->extraInputAttributes(['dir' => 'ltr']),
                    ]),
            ]);
    }
}
