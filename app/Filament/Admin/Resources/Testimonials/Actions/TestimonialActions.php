<?php

namespace App\Filament\Admin\Resources\Testimonials\Actions;

use App\Filament\Admin\Resources\Testimonials\Support\TestimonialWorkflow;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Review and privacy actions on testimonials, shared by the table and the edit page: approve (only with recorded
 * consent), reject (with a reason), archive, withdraw consent (Law 18-07) and download the private consent document
 * (ViewConsent:Testimonial only: national administrators, never the media cell). Each action is authorized by
 * TestimonialPolicy and authorized again by TestimonialWorkflow.
 */
final class TestimonialActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('site-content.testimonials.actions.approve.label'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedCheckCircle)
            ->modalHeading(__('site-content.testimonials.actions.approve.modal_heading'))
            ->modalDescription(__('site-content.testimonials.actions.approve.modal_description'))
            ->modalSubmitActionLabel(__('site-content.testimonials.actions.approve.submit'))
            ->authorize('approve')
            ->action(function (Testimonial $record): void {
                TestimonialWorkflow::approve($record, self::actor());
            })
            ->successNotificationTitle(__('site-content.testimonials.actions.approve.success'));
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(__('site-content.testimonials.actions.reject.label'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalIcon(Heroicon::OutlinedXCircle)
            ->modalHeading(__('site-content.testimonials.actions.reject.modal_heading'))
            ->modalSubmitActionLabel(__('site-content.testimonials.actions.reject.submit'))
            ->authorize('reject')
            ->schema([
                Textarea::make('reason')
                    ->label(__('site-content.testimonials.actions.reject.reason'))
                    ->helperText(__('site-content.testimonials.actions.reject.reason_help'))
                    ->required()
                    ->maxLength(2000)
                    ->rows(4),
            ])
            ->action(function (Testimonial $record, array $data): void {
                TestimonialWorkflow::reject($record, (string) ($data['reason'] ?? ''), self::actor());
            })
            ->successNotificationTitle(__('site-content.testimonials.actions.reject.success'));
    }

    public static function archive(): Action
    {
        return Action::make('archive')
            ->label(__('site-content.testimonials.actions.archive.label'))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('site-content.testimonials.actions.archive.modal_heading'))
            ->modalDescription(__('site-content.testimonials.actions.archive.modal_description'))
            ->modalSubmitActionLabel(__('site-content.testimonials.actions.archive.submit'))
            ->authorize(fn (Testimonial $record): bool => TestimonialWorkflow::canArchive(self::actor(), $record))
            ->action(function (Testimonial $record): void {
                TestimonialWorkflow::archive($record, self::actor());
            })
            ->successNotificationTitle(__('site-content.testimonials.actions.archive.success'));
    }

    public static function withdrawConsent(): Action
    {
        return Action::make('withdrawConsent')
            ->label(__('site-content.testimonials.actions.withdraw_consent.label'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('site-content.testimonials.actions.withdraw_consent.modal_heading'))
            ->modalDescription(__('site-content.testimonials.actions.withdraw_consent.modal_description'))
            ->modalSubmitActionLabel(__('site-content.testimonials.actions.withdraw_consent.submit'))
            ->authorize('withdrawConsent')
            ->visible(fn (Testimonial $record): bool => ! $record->trashed() && (
                $record->hasConsent()
                || $record->consent_photo
                || $record->consent_video
                || $record->hasMedia(Testimonial::PHOTO_COLLECTION)
                || $record->hasMedia(Testimonial::CONSENT_DOCUMENT_COLLECTION)
            ))
            ->action(function (Testimonial $record): void {
                TestimonialWorkflow::withdrawConsent($record, self::actor());
            })
            ->successNotificationTitle(__('site-content.testimonials.actions.withdraw_consent.success'));
    }

    /**
     * Streams the private consent document to an authorized administrator; nothing ever links to it publicly.
     */
    public static function downloadConsentDocument(): Action
    {
        return Action::make('downloadConsentDocument')
            ->label(__('site-content.testimonials.actions.download_consent.label'))
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->color('gray')
            ->authorize('viewConsent')
            ->visible(fn (Testimonial $record): bool => $record->hasMedia(Testimonial::CONSENT_DOCUMENT_COLLECTION))
            ->action(function (Testimonial $record): ?StreamedResponse {
                abort_unless(self::actor()->can('viewConsent', $record), 403);

                return $record->getFirstMedia(Testimonial::CONSENT_DOCUMENT_COLLECTION)?->toResponse(request());
            });
    }

    private static function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Testimonial actions need an authenticated administrator.');
        }

        return $user;
    }
}
