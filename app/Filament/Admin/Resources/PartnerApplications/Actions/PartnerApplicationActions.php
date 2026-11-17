<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Actions;

use App\Actions\Partners\ApprovePartnerApplication;
use App\Actions\Partners\PartnerApplicationDecisionRefused;
use App\Actions\Partners\RejectPartnerApplication;
use App\Actions\Partners\ResendPartnerInvitation;
use App\Console\Commands\PurgePartnerApplicationsCommand;
use App\Enums\Locale;
use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Models\PartnerApplication;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ForceDeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use LogicException;

/**
 * Review actions on partner applications, shared by the table, the view page and the dashboard widget:
 * approve (creates the organisation and the partner account, e-mails the invitation), reject (with a reason,
 * e-mailed to the applicant) and resend the invitation of an approved partner who never signed in; plus the
 * permanent deletion that erases an application completely (forceDelete()).
 *
 * Each action is authorized through PartnerApplicationPolicy (approve, reject) or Approve:PartnerApplication
 * (resend), and authorized again by the action classes. A refused decision (no longer pending, e-mail already used)
 * closes the modal with an explanation instead of failing silently.
 */
final class PartnerApplicationActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('partners.applications.actions.approve.label'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalHeading(fn (PartnerApplication $record): string => __('partners.applications.actions.approve.modal_heading', ['organization' => $record->organization_name]))
            ->modalDescription(fn (PartnerApplication $record): string => ApprovePartnerApplication::contactEmailIsTaken($record)
                ? __('partners.errors.email_taken')
                : __('partners.applications.actions.approve.modal_description'))
            ->modalSubmitActionLabel(__('partners.applications.actions.approve.submit'))
            ->modalWidth('2xl')
            ->authorize('approve')
            ->fillForm(fn (PartnerApplication $record): array => [
                'name' => [
                    Locale::Ar->value => $record->organization_name,
                    Locale::Fr->value => $record->organization_name,
                    Locale::En->value => $record->organization_name,
                ],
                'type' => $record->organization_type,
                'tier' => null,
                'is_public' => false,
            ])
            ->schema([
                Grid::make(['default' => 1, 'sm' => 3])
                    ->schema(array_map(
                        static fn (Locale $locale): TextInput => TextInput::make("name.{$locale->value}")
                            ->label(__('partners.applications.actions.approve.name', ['language' => $locale->getLabel()]))
                            ->required($locale === Locale::Ar)
                            ->maxLength(200)
                            ->extraInputAttributes(['lang' => $locale->value, 'dir' => $locale->direction()]),
                        Locale::cases(),
                    )),
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        Select::make('type')
                            ->label(__('models.attributes.type'))
                            ->options(OrganizationType::class)
                            ->enum(OrganizationType::class)
                            ->required()
                            ->native(false),
                        Select::make('tier')
                            ->label(__('models.attributes.tier'))
                            ->options(PartnerTier::class)
                            ->enum(PartnerTier::class)
                            ->placeholder(__('partners.organizations.fields.no_tier'))
                            ->native(false),
                    ]),
                Toggle::make('is_public')
                    ->label(__('models.attributes.is_public'))
                    ->helperText(__('partners.organizations.fields.is_public_help')),
            ])
            ->action(function (PartnerApplication $record, array $data, Action $action): void {
                try {
                    app(ApprovePartnerApplication::class)->handle($record, $data, self::actor());
                } catch (PartnerApplicationDecisionRefused $exception) {
                    self::refuse($action, $exception);
                }
            })
            ->successNotificationTitle(__('partners.applications.actions.approve.success'));
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(__('partners.applications.actions.reject.label'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalIcon(Heroicon::OutlinedXCircle)
            ->modalHeading(fn (PartnerApplication $record): string => __('partners.applications.actions.reject.modal_heading', ['organization' => $record->organization_name]))
            ->modalDescription(__('partners.applications.actions.reject.modal_description'))
            ->modalSubmitActionLabel(__('partners.applications.actions.reject.submit'))
            ->authorize('reject')
            ->schema([
                Textarea::make('reason')
                    ->label(__('partners.applications.actions.reject.reason'))
                    ->helperText(__('partners.applications.actions.reject.reason_help'))
                    ->required()
                    ->maxLength(2000)
                    ->rows(4),
            ])
            ->action(function (PartnerApplication $record, array $data, Action $action): void {
                try {
                    app(RejectPartnerApplication::class)->handle($record, (string) ($data['reason'] ?? ''), self::actor());
                    $record->refresh();
                } catch (PartnerApplicationDecisionRefused $exception) {
                    self::refuse($action, $exception);
                }
            })
            ->successNotificationTitle(__('partners.applications.actions.reject.success'));
    }

    public static function resendInvitation(): Action
    {
        return Action::make('resendInvitation')
            ->label(__('partners.applications.actions.resend.label'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedEnvelope)
            ->modalHeading(__('partners.applications.actions.resend.modal_heading'))
            ->modalDescription(fn (PartnerApplication $record): string => __('partners.applications.actions.resend.modal_description', [
                'email' => $record->user !== null ? $record->user->email : $record->contact_email,
            ]))
            ->modalSubmitActionLabel(__('partners.applications.actions.resend.submit'))
            ->authorize(fn (PartnerApplication $record): bool => ResendPartnerInvitation::canResend(self::actor(), $record))
            ->action(function (PartnerApplication $record, Action $action): void {
                try {
                    app(ResendPartnerInvitation::class)->handle($record, self::actor());
                } catch (PartnerApplicationDecisionRefused $exception) {
                    self::refuse($action, $exception);
                }
            })
            ->successNotificationTitle(__('partners.applications.actions.resend.success'));
    }

    /**
     * Permanent deletion (PartnerApplicationPolicy::forceDelete). It erases the application the same way as the
     * retention command (PurgePartnerApplicationsCommand::eraseApplication): its audit entries, the reviewers' bell
     * entries naming the organisation, then the row, without writing a last entry, as Law 18-07 expects.
     */
    public static function forceDelete(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->using(function (PartnerApplication $record): bool {
                PurgePartnerApplicationsCommand::eraseApplication($record);

                return true;
            });
    }

    protected static function refuse(Action $action, PartnerApplicationDecisionRefused $exception): void
    {
        Notification::make()
            ->danger()
            ->title(__('partners.errors.refused_title'))
            ->body($exception->getMessage())
            ->send();

        $action->cancel();
    }

    protected static function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Partner application actions need an authenticated administrator.');
        }

        return $user;
    }
}
