<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\ConversionEventType;
use App\Enums\NewsletterSubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\SubscribeNewsletterRequest;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\PublicSite\NewsletterConfirmation;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Newsletter double opt-in and one-click unsubscribe (Phase 3 contract §4.1, §8.2, Law 18-07): `newsletter.subscribe`,
 * `newsletter.confirm`, `newsletter.unsubscribe` and `newsletter.unsubscribe.store` (signed; a missing subscriber
 * renders the invalid page through the routes' `missing()` handler).
 *
 * - Subscribing always answers with the same neutral message, whether the address is new, pending or confirmed, so
 *   the form never reveals who is subscribed. A new address gets a pending row and the confirmation e-mail; a pending
 *   one gets the e-mail again at most every RESEND_AFTER_MINUTES minutes; a confirmed one gets nothing.
 * - Confirming (valid signature) turns the row confirmed; its page links to the unsubscribe page (a plain GET link:
 *   deleting still takes the button there). Unsubscribing deletes the row (no "unsubscribed" state is kept).
 *   Unsubscribing works even while the module is off: withdrawing consent must always be possible.
 * - The status pages use the subscriber's newsletter language (the link comes from an e-mail in that language).
 */
class NewsletterController extends Controller
{
    public const int RESEND_AFTER_MINUTES = 10;

    public function subscribe(SubscribeNewsletterRequest $request, ConversionRecorder $recorder): RedirectResponse
    {
        if ($request->isSpam()) {
            return $this->subscribed();
        }

        /** @var array{email: string, source?: string|null} $data */
        $data = $request->validated();
        $subscriber = NewsletterSubscriber::query()->where('email', $data['email'])->first();

        if ($subscriber === null) {
            $subscriber = NewsletterSubscriber::create([
                'email' => $data['email'],
                'locale' => $request->newsletterLocale(),
                'status' => NewsletterSubscriptionStatus::Pending,
                'source' => $data['source'] ?? null,
                'consent_version' => (string) config('asr.privacy.newsletter_consent_version'),
                'consented_at' => now(),
                'user_id' => $this->ownAccountId($request, $data['email']),
            ]);

            $this->sendConfirmation($subscriber);

            $recorder->record(ConversionEventType::NewsletterSubscribed, $request, ['placement' => $data['source'] ?? null]);

            return $this->subscribed();
        }

        if ($subscriber->status === NewsletterSubscriptionStatus::Pending && $this->mayResend($subscriber)) {
            // A new request renews the consent record and the language of the e-mail.
            $subscriber->fill([
                'locale' => $request->newsletterLocale(),
                'consent_version' => (string) config('asr.privacy.newsletter_consent_version'),
                'consented_at' => now(),
            ]);

            $this->sendConfirmation($subscriber);
        }

        return $this->subscribed();
    }

    public function confirm(Request $request, NewsletterSubscriber $subscriber, ConversionRecorder $recorder): Response
    {
        if (! SubscribeNewsletterRequest::isOpen()) {
            throw new NotFoundHttpException;
        }

        $this->useSubscriberLocale($subscriber);

        if ($subscriber->status !== NewsletterSubscriptionStatus::Confirmed) {
            $subscriber->forceFill([
                'status' => NewsletterSubscriptionStatus::Confirmed,
                'confirmed_at' => now(),
            ])->save();

            $recorder->record(ConversionEventType::NewsletterConfirmed, $request, ['placement' => $subscriber->source]);
        }

        return self::status('confirmed', ['unsubscribeUrl' => $subscriber->unsubscribeUrl()]);
    }

    public function showUnsubscribe(Request $request, NewsletterSubscriber $subscriber): Response
    {
        $this->useSubscriberLocale($subscriber);

        return self::status('unsubscribe', ['unsubscribeUrl' => $request->fullUrl()]);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): Response
    {
        $this->useSubscriberLocale($subscriber);

        $subscriber->delete();

        return self::status('unsubscribed');
    }

    /**
     * The status page (`public/NewsletterStatus`), also used for invalid or expired links.
     *
     * @param  array<string, mixed>  $props
     */
    public static function status(string $status, array $props = []): Response
    {
        return Inertia::render('public/NewsletterStatus', ['status' => $status, ...$props]);
    }

    protected function sendConfirmation(NewsletterSubscriber $subscriber): void
    {
        $subscriber->confirmation_sent_at = now();
        $subscriber->save();

        Notification::route('mail', $subscriber->email)
            ->notify((new NewsletterConfirmation($subscriber))->locale($subscriber->locale->value));
    }

    protected function mayResend(NewsletterSubscriber $subscriber): bool
    {
        return $subscriber->confirmation_sent_at === null
            || $subscriber->confirmation_sent_at->lte(now()->subMinutes(self::RESEND_AFTER_MINUTES));
    }

    /**
     * The signed-in member's id when they subscribe their own account address (no look-up of other accounts by e-mail).
     */
    protected function ownAccountId(Request $request, string $email): ?int
    {
        $user = $request->user();

        return $user instanceof User && mb_strtolower($user->email) === $email ? (int) $user->getKey() : null;
    }

    /**
     * Status pages answer in the newsletter language (for this response only; the visitor's session is untouched).
     */
    protected function useSubscriberLocale(NewsletterSubscriber $subscriber): void
    {
        app()->setLocale($subscriber->locale->value);
    }

    protected function subscribed(): RedirectResponse
    {
        return back()->with('success', __('engagement.newsletter.success'));
    }
}
