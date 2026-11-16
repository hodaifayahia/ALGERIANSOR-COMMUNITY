<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Filament\Admin\Pages\Settings\Support\EmailDomains;
use App\Settings\RegistrationSettings;
use BackedEnum;
use Closure;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Sign-up rules: registration open or closed, the e-mail domain whitelist (stored lowercase, exact match,
 * see RegistrationSettings::allowsEmail()) and which member types wait for an administrator's approval.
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
                    $this->toggle('registration_open'),
                ]),

            Section::make(__('settings.registration.sections.domains.heading'))
                ->description(__('settings.registration.sections.domains.description'))
                ->icon(Heroicon::OutlinedAtSymbol)
                ->key('domains', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    $this->toggle('restrict_email_domains')->live(),
                    TagsInput::make('allowed_email_domains')
                        ->label(__('settings.registration.fields.allowed_email_domains.label'))
                        ->helperText(__('settings.registration.fields.allowed_email_domains.helper'))
                        ->placeholder(__('settings.registration.fields.allowed_email_domains.placeholder'))
                        ->splitKeys(['Tab', ',', ' '])
                        ->trim()
                        ->required(fn (Get $get): bool => (bool) $get('restrict_email_domains'))
                        ->validationMessages([
                            'required' => __('settings.registration.validation.domains_required'),
                        ])
                        ->nestedRecursiveRules([
                            'string',
                            'max:253',
                            static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                if (is_string($value) && EmailDomains::isValid($value)) {
                                    return;
                                }

                                $fail(__('settings.registration.validation.domain', [
                                    'domain' => is_scalar($value) ? (string) $value : '',
                                ]));
                            },
                        ])
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->dehydrateStateUsing(static fn (mixed $state): array => EmailDomains::normalizeList(is_array($state) ? $state : [])),
                ]),

            Section::make(__('settings.registration.sections.approval.heading'))
                ->description(__('settings.registration.sections.approval.description'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->key('approval', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    $this->toggle('teachers_require_approval'),
                    $this->toggle('staff_require_approval'),
                ]),
        ]);
    }

    protected function toggle(string $property): Toggle
    {
        return Toggle::make($property)
            ->label(__("settings.registration.fields.{$property}.label"))
            ->helperText(__("settings.registration.fields.{$property}.helper"));
    }
}
