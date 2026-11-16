<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Schemas;

use App\Actions\Partners\ResendPartnerInvitation;
use App\Enums\Locale;
use App\Enums\PartnershipInterest;
use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Models\PartnerApplication;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * Every field of an application: organisation, contact person, request, consent (timestamps and version of the
 * documents accepted) and the review (decision, reviewer, reason, organisation and account created, anonymisation).
 */
class PartnerApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('partners.applications.sections.organization'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('organization_name')
                            ->label(__('models.attributes.organization_name'))
                            ->weight(FontWeight::Medium),
                        TextEntry::make('organization_type')
                            ->label(__('models.attributes.organization_type'))
                            ->badge(),
                        TextEntry::make('website')
                            ->label(__('models.attributes.website'))
                            ->url(fn (PartnerApplication $record): ?string => $record->website, shouldOpenInNewTab: true)
                            ->placeholder(__('partners.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('city')
                            ->label(__('models.attributes.city'))
                            ->placeholder(__('partners.common.not_set')),
                    ]),
                Section::make(__('partners.applications.sections.review'))
                    ->icon(Heroicon::OutlinedScale)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('status')
                            ->label(__('models.attributes.status'))
                            ->badge(),
                        TextEntry::make('created_at')
                            ->label(__('partners.applications.fields.submitted_at'))
                            ->isoDateTime('LLL')
                            ->isoDateTimeTooltip(),
                        TextEntry::make('reviewer')
                            ->label(__('models.attributes.reviewed_by'))
                            ->state(fn (PartnerApplication $record): ?string => $record->reviewer?->display_name)
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('reviewed_at')
                            ->label(__('models.attributes.reviewed_at'))
                            ->isoDateTime('LLL')
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('decision_note')
                            ->label(__('models.attributes.decision_note'))
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('organization')
                            ->label(__('models.attributes.organization'))
                            ->state(fn (PartnerApplication $record): ?string => $record->organization?->name)
                            ->url(fn (PartnerApplication $record): ?string => $record->organization !== null && (auth()->user()?->can('view', $record->organization) ?? false)
                                ? OrganizationResource::getUrl('view', ['record' => $record->organization])
                                : null)
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('partner_account')
                            ->label(__('partners.applications.fields.partner_account'))
                            ->state(fn (PartnerApplication $record): ?string => static::accountState($record->user))
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('contact_anonymised_at')
                            ->label(__('models.attributes.contact_anonymised_at'))
                            ->isoDateTime('LLL')
                            ->visible(fn (PartnerApplication $record): bool => $record->contact_anonymised_at !== null),
                    ]),
                Section::make(__('partners.applications.sections.contact'))
                    ->icon(Heroicon::OutlinedUser)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('contact_name')
                            ->label(__('models.attributes.contact_name')),
                        TextEntry::make('contact_name_ar')
                            ->label(__('models.attributes.contact_name_ar'))
                            ->placeholder(__('partners.common.not_set'))
                            ->extraAttributes(['lang' => 'ar', 'dir' => 'rtl']),
                        TextEntry::make('contact_role')
                            ->label(__('models.attributes.contact_role'))
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('contact_email')
                            ->label(__('models.attributes.contact_email'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('contact_phone')
                            ->label(__('models.attributes.contact_phone'))
                            ->placeholder(__('partners.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('locale')
                            ->label(__('partners.applications.fields.locale'))
                            ->formatStateUsing(fn (?string $state): string => Locale::tryFrom((string) $state)?->getLabel() ?? (string) $state),
                    ]),
                Section::make(__('partners.applications.sections.consent'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('privacy_consent_at')
                            ->label(__('models.attributes.privacy_consent_at'))
                            ->isoDateTime('LLL'),
                        TextEntry::make('terms_accepted_at')
                            ->label(__('models.attributes.terms_accepted_at'))
                            ->isoDateTime('LLL'),
                        TextEntry::make('consent_version')
                            ->label(__('models.attributes.consent_version'))
                            ->badge()
                            ->color('gray'),
                    ]),
                Section::make(__('partners.applications.sections.request'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('interests')
                            ->label(__('models.attributes.interests'))
                            ->state(fn (PartnerApplication $record): array => $record->interests
                                ->map(fn (PartnershipInterest $interest): string => $interest->getLabel())
                                ->values()
                                ->all())
                            ->badge(),
                        TextEntry::make('message')
                            ->label(__('models.attributes.message'))
                            ->placeholder(__('partners.applications.fields.no_message'))
                            ->prose(),
                    ]),
            ]);
    }

    /**
     * "e-mail · last sign-in …", "e-mail · invitation accepted, never signed in" or "e-mail · never signed in" for the
     * partner account the approval created, so reviewers do not take an accepted invitation for a lost one.
     */
    protected static function accountState(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        if ($user->last_login_at !== null) {
            return __('partners.applications.fields.account_last_sign_in', ['email' => $user->email, 'date' => $user->last_login_at->isoFormat('LLL')]);
        }

        return ResendPartnerInvitation::hasAccepted($user)
            ? __('partners.applications.fields.account_accepted_never_signed_in', ['email' => $user->email])
            : __('partners.applications.fields.account_never_signed_in', ['email' => $user->email]);
    }
}
