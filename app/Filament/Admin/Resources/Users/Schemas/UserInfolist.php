<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Enums\Role;
use App\Models\Cause;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Member page: identity and roles, account status (with the reason of the last change), university
 * profile, sign-in and consent details, causes. Dates use the locale's own ISO formats ("LLL").
 */
class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('admin.users.sections.identity'))
                    ->icon(Heroicon::OutlinedIdentification)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        ImageEntry::make('avatar')
                            ->label(__('models.attributes.avatar'))
                            ->state(fn (User $record): string => Filament::getUserAvatarUrl($record))
                            ->alt(fn (User $record): string => __('admin.users.columns.avatar_alt', ['name' => $record->display_name]))
                            ->circular()
                            ->imageSize(80)
                            ->columnSpanFull(),
                        TextEntry::make('name_ar')
                            ->label(__('models.attributes.name_ar'))
                            ->extraAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        TextEntry::make('name')
                            ->label(__('models.attributes.name'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('email')
                            ->label(__('models.attributes.email'))
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->copyable()
                            ->copyMessage(__('admin.common.copied')),
                        TextEntry::make('locale')
                            ->label(__('models.attributes.locale'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('roles_list')
                            ->label(__('models.attributes.roles'))
                            ->state(fn (User $record): array => array_values(array_filter([
                                $record->primaryRole(),
                                $record->isMediaCell() ? Role::MediaCell : null,
                            ])))
                            ->badge()
                            ->placeholder(__('admin.users.fields.no_role'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('admin.users.sections.status'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('status')
                            ->label(__('models.attributes.status'))
                            ->badge(),
                        TextEntry::make('status_reason')
                            ->label(__('models.attributes.status_reason'))
                            ->visible(fn (User $record): bool => filled($record->status_reason)),
                        TextEntry::make('status_changed_at')
                            ->label(__('models.attributes.status_changed_at'))
                            ->since()
                            ->isoDateTimeTooltip()
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('approved_at')
                            ->label(__('models.attributes.approved_at'))
                            ->isoDateTime()
                            ->visible(fn (User $record): bool => $record->approved_at !== null),
                        TextEntry::make('approver_name')
                            ->label(__('models.attributes.approved_by'))
                            ->state(fn (User $record): ?string => $record->approver?->display_name)
                            ->visible(fn (User $record): bool => $record->approved_by !== null),
                        TextEntry::make('deleted_at')
                            ->label(__('models.attributes.deleted_at'))
                            ->isoDateTime()
                            ->color('danger')
                            ->visible(fn (User $record): bool => $record->trashed()),
                    ]),
                Section::make(__('admin.users.sections.university'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('institution.name')
                            ->label(__('models.attributes.institution'))
                            ->placeholder(__('admin.users.fields.no_institution')),
                        TextEntry::make('profile.member_type')
                            ->label(__('models.attributes.member_type'))
                            ->badge()
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('profile.graduation_year')
                            ->label(__('models.attributes.graduation_year'))
                            ->visible(fn (User $record): bool => $record->profile?->isAlumni() ?? false)
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('profile.graduated_at')
                            ->label(__('models.attributes.graduated_at'))
                            ->isoDateTime()
                            ->visible(fn (User $record): bool => $record->profile?->graduated_at !== null),
                        TextEntry::make('profile.level')
                            ->label(__('models.attributes.level'))
                            ->placeholder(__('admin.common.not_applicable')),
                        TextEntry::make('profile.faculty.name')
                            ->label(__('models.attributes.faculty'))
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('profile.department.name')
                            ->label(__('models.attributes.department'))
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('profile.student_id')
                            ->label(__('models.attributes.student_id'))
                            ->placeholder(__('admin.common.not_applicable'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('profile.employee_id')
                            ->label(__('models.attributes.employee_id'))
                            ->placeholder(__('admin.common.not_applicable'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('profile.phone')
                            ->label(__('models.attributes.phone'))
                            ->icon(Heroicon::OutlinedPhone)
                            ->placeholder(__('admin.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('profile.visibility')
                            ->label(__('models.attributes.visibility'))
                            ->badge()
                            ->color('gray')
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('profile.skills')
                            ->label(__('models.attributes.skills'))
                            ->badge()
                            ->color('gray')
                            ->placeholder(__('admin.common.none'))
                            ->columnSpanFull(),
                        TextEntry::make('profile.bio')
                            ->label(__('models.attributes.bio'))
                            ->placeholder(__('admin.common.none'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('admin.users.sections.security'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        IconEntry::make('email_verified')
                            ->label(__('admin.users.fields.email_verified'))
                            ->state(fn (User $record): bool => $record->hasVerifiedEmail())
                            ->boolean(),
                        IconEntry::make('two_factor')
                            ->label(__('admin.users.fields.two_factor'))
                            ->state(fn (User $record): bool => $record->two_factor_confirmed_at !== null)
                            ->boolean(),
                        TextEntry::make('last_login_at')
                            ->label(__('models.attributes.last_login_at'))
                            ->since()
                            ->isoDateTimeTooltip()
                            ->placeholder(__('admin.users.fields.never_signed_in')),
                        TextEntry::make('created_at')
                            ->label(__('admin.users.fields.registered_at'))
                            ->isoDateTime(),
                        TextEntry::make('onboarded_at')
                            ->label(__('models.attributes.onboarded_at'))
                            ->isoDateTime()
                            ->placeholder(__('admin.users.fields.not_onboarded')),
                        TextEntry::make('privacy_consent_at')
                            ->label(__('models.attributes.privacy_consent_at'))
                            ->isoDateTime()
                            ->placeholder(__('admin.common.not_set')),
                        TextEntry::make('consent_version')
                            ->label(__('models.attributes.consent_version'))
                            ->placeholder(__('admin.common.not_set')),
                    ]),
                Section::make(__('admin.users.sections.causes'))
                    ->icon(Heroicon::OutlinedHeart)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('causes_list')
                            ->hiddenLabel()
                            ->label(__('admin.users.fields.causes'))
                            ->state(fn (User $record): array => $record->causes
                                ->map(fn (Cause $cause): string => $cause->name)
                                ->values()
                                ->all())
                            ->badge()
                            ->color('primary')
                            ->placeholder(__('admin.users.fields.no_causes')),
                    ]),
            ]);
    }
}
