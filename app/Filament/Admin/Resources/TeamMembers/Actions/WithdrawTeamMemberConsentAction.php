<?php

namespace App\Filament\Admin\Resources\TeamMembers\Actions;

use App\Models\PublicPage;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * "Withdraw consent" on a team member (contract §8.5, Law 18-07): clears the photo consent, deletes the photo
 * (original and public conversions) and unpublishes the member; one `consent_withdrawn` audit entry replaces the
 * generic "updated" one. Authorized by TeamMemberPolicy::withdrawConsent.
 */
final class WithdrawTeamMemberConsentAction
{
    public const string EVENT = 'consent_withdrawn';

    public static function make(): Action
    {
        return Action::make('withdrawConsent')
            ->label(__('site-content.team.actions.withdraw_consent.label'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('site-content.team.actions.withdraw_consent.modal_heading'))
            ->modalDescription(__('site-content.team.actions.withdraw_consent.modal_description'))
            ->modalSubmitActionLabel(__('site-content.team.actions.withdraw_consent.submit'))
            ->authorize('withdrawConsent')
            ->visible(fn (TeamMember $record): bool => $record->photo_consent_at !== null
                || $record->is_published
                || $record->hasMedia(TeamMember::PHOTO_COLLECTION))
            ->action(function (TeamMember $record): void {
                $actor = Filament::auth()->user();

                self::withdraw($record, $actor instanceof User ? $actor : null);
            })
            ->successNotificationTitle(__('site-content.team.actions.withdraw_consent.success'));
    }

    public static function withdraw(TeamMember $member, ?User $actor): void
    {
        DB::transaction(function () use ($member, $actor): void {
            $old = [
                'photo_consent_at' => $member->photo_consent_at?->toIso8601String(),
                'is_published' => $member->is_published,
            ];

            activity()->withoutLogging(fn (): bool => $member->forceFill([
                'photo_consent_at' => null,
                'is_published' => false,
            ])->save());

            $member->clearMediaCollection(TeamMember::PHOTO_COLLECTION);

            activity()
                ->useLog(PublicPage::ACTIVITY_LOG)
                ->performedOn($member)
                ->causedBy($actor)
                ->event(self::EVENT)
                ->withChanges([
                    'attributes' => ['photo_consent_at' => null, 'is_published' => false, 'photo' => null],
                    'old' => $old,
                ])
                ->log(self::EVENT);
        });
    }
}
