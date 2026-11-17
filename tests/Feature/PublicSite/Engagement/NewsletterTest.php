<?php

use App\Enums\ConversionEventType;
use App\Enums\Locale;
use App\Enums\NewsletterSubscriptionStatus;
use App\Enums\Role;
use App\Models\NewsletterSubscriber;
use App\Notifications\PublicSite\NewsletterConfirmation;
use App\Settings\FeatureSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\Mime\Email;
use Tests\Feature\PublicSite\Engagement\Support\FakeConversionRecorder;

/*
 * Newsletter double opt-in (Phase 3 contract §8.2, Law 18-07): neutral answers, the confirmation e-mail with a
 * temporary signed link in the subscriber's language, the resend throttle, confirmation, unsubscription (deleting the
 * address, also as a one-click POST without CSRF token), and the `newsletter` feature flag.
 */

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newsletterPayload(array $overrides = []): array
{
    return array_merge([
        'email' => '  Reader.Test@Example.com ',
        'locale' => 'fr',
        'consent' => true,
        'source' => 'news_social',
        'hp_field' => '',
    ], $overrides);
}

function setNewsletterFlag(bool $enabled): void
{
    $settings = app(FeatureSettings::class);
    $settings->newsletter = $enabled;
    $settings->save();
}

beforeEach(function (): void {
    $this->recorder = FakeConversionRecorder::bind();
    Notification::fake();
});

it('stores a pending subscription and sends the confirmation e-mail in the chosen language', function (): void {
    $this->from('/')
        ->post('/newsletter', newsletterPayload())
        ->assertRedirect('/')
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('engagement.newsletter.success'));

    $subscriber = NewsletterSubscriber::query()->sole();

    expect($subscriber->email)->toBe('reader.test@example.com')
        ->and($subscriber->status)->toBe(NewsletterSubscriptionStatus::Pending)
        ->and($subscriber->locale)->toBe(Locale::Fr)
        ->and($subscriber->source)->toBe('news_social')
        ->and($subscriber->consent_version)->toBe(config('asr.privacy.newsletter_consent_version'))
        ->and($subscriber->confirmation_sent_at)->not->toBeNull()
        ->and($subscriber->confirmed_at)->toBeNull()
        ->and($subscriber->user_id)->toBeNull()
        ->and($this->recorder->types())->toBe([ConversionEventType::NewsletterSubscribed]);

    Notification::assertSentOnDemand(
        NewsletterConfirmation::class,
        function (NewsletterConfirmation $notification, array $channels, AnonymousNotifiable $notifiable) use ($subscriber): bool {
            $mail = $notification->toMail($notifiable);
            $link = (string) $mail->actionUrl;

            return $notifiable->routeNotificationFor('mail') === 'reader.test@example.com'
                && $notification->locale === 'fr'
                && $notification instanceof ShouldQueue
                && str_contains($link, '/newsletter/confirm/'.$subscriber->uuid)
                && str_contains($link, 'expires=')
                && URL::hasValidSignature(Request::create($link));
        },
    );
});

it('writes the confirmation e-mail in the subscriber language', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create(['locale' => Locale::Ar]);

    app()->setLocale('ar');
    $mail = (new NewsletterConfirmation($subscriber))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe(__('engagement.newsletter.mail.subject', [], 'ar'))
        ->and($mail->actionText)->toBe(__('engagement.newsletter.mail.button', [], 'ar'));
});

it('puts the unsubscribe link in the confirmation e-mail and in its one-click unsubscribe headers', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create(['locale' => Locale::En]);

    app()->setLocale('en');
    $mail = (new NewsletterConfirmation($subscriber))->toMail(new AnonymousNotifiable);
    $html = (string) $mail->render();

    $symfonyMessage = new Email;
    foreach ($mail->callbacks as $callback) {
        $callback($symfonyMessage);
    }

    $headerLink = trim((string) $symfonyMessage->getHeaders()->getHeaderBody('List-Unsubscribe'), '<>');

    expect($html)->toContain('href="'.$subscriber->unsubscribeUrl().'"')
        ->toContain(__('engagement.newsletter.mail.unsubscribe_link'))
        ->toContain(e(__('engagement.newsletter.mail.unsubscribe')))
        ->and($headerLink)->toBe($subscriber->unsubscribeUrl())
        ->and($symfonyMessage->getHeaders()->getHeaderBody('List-Unsubscribe-Post'))->toBe('List-Unsubscribe=One-Click');

    // RFC 8058: the mail client POSTs `List-Unsubscribe=One-Click` to the header link, without a CSRF token.
    $this->post($headerLink, ['List-Unsubscribe' => 'One-Click'])->assertOk();

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeFalse();
});

it('answers the same way for a new, a pending and a confirmed address', function (): void {
    NewsletterSubscriber::factory()->create(['email' => 'pending@example.com', 'confirmation_sent_at' => now()]);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'confirmed@example.com']);

    foreach (['new@example.com', 'pending@example.com', 'confirmed@example.com'] as $email) {
        $this->from('/')
            ->post('/newsletter', newsletterPayload(['email' => $email]))
            ->assertRedirect('/')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('engagement.newsletter.success'));
    }

    expect(NewsletterSubscriber::query()->count())->toBe(3);

    Notification::assertSentOnDemandTimes(NewsletterConfirmation::class, 1);
});

it('sends the confirmation again to a pending address only after ten minutes', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create([
        'email' => 'pending@example.com',
        'locale' => Locale::Ar,
        'confirmation_sent_at' => now()->subMinutes(5),
    ]);

    $this->from('/')->post('/newsletter', newsletterPayload(['email' => 'pending@example.com']));
    Notification::assertNothingSent();

    $this->travel(6)->minutes();

    $this->from('/')->post('/newsletter', newsletterPayload(['email' => 'pending@example.com', 'locale' => 'en']));

    Notification::assertSentOnDemandTimes(NewsletterConfirmation::class, 1);

    expect($subscriber->fresh()->locale)->toBe(Locale::En)
        ->and($subscriber->fresh()->confirmation_sent_at->isSameMinute(now()))->toBeTrue();
});

it('links the subscription to the signed-in member only for their own address', function (): void {
    $student = createUser(Role::Student, ['email' => 'student.reader@example.com']);

    $this->actingAs($student)->from('/')->post('/newsletter', newsletterPayload(['email' => 'STUDENT.reader@example.com']));
    $this->actingAs($student)->from('/')->post('/newsletter', newsletterPayload(['email' => 'someone.else@example.com']));

    expect(NewsletterSubscriber::query()->where('email', 'student.reader@example.com')->value('user_id'))->toBe($student->id)
        ->and(NewsletterSubscriber::query()->where('email', 'someone.else@example.com')->value('user_id'))->toBeNull();
});

it('validates the sign-up', function (array $overrides, string $field): void {
    $this->from('/')->post('/newsletter', newsletterPayload($overrides))->assertSessionHasErrors([$field]);

    expect(NewsletterSubscriber::query()->count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'invalid email' => [['email' => 'not-an-email'], 'email'],
    'no consent' => [['consent' => false], 'consent'],
    'unknown language' => [['locale' => 'de'], 'locale'],
    'malformed source' => [['source' => 'Footer <script>'], 'source'],
]);

it('uses the landing copy for the consent error', function (): void {
    $this->from('/')->post('/newsletter', newsletterPayload(['consent' => false]))
        ->assertSessionHasErrors(['consent' => __('engagement.newsletter.validation.consent')]);
});

it('drops a submission that fills the honeypot without storing or sending anything', function (): void {
    $this->from('/')
        ->post('/newsletter', newsletterPayload(['hp_field' => 'bot']))
        ->assertRedirect('/')
        ->assertSessionHas('success', __('engagement.newsletter.success'));

    expect(NewsletterSubscriber::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('throttles sign-ups of the same address with the translated error', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->from('/')->post('/newsletter', newsletterPayload(['email' => 'same@example.com']))->assertSessionHasNoErrors();
    }

    $this->from('/')
        ->post('/newsletter', newsletterPayload(['email' => 'same@example.com']))
        ->assertSessionHasErrors(['email' => __('engagement.errors.rate_limited')]);
});

it('confirms a pending address from a valid link, in the subscriber language', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create(['locale' => Locale::En, 'source' => 'footer']);

    $this->get($subscriber->confirmationUrl())
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/NewsletterStatus', false)
            ->where('status', 'confirmed')
            ->where('unsubscribeUrl', $subscriber->unsubscribeUrl())
            ->where('app.locale', 'en'));

    $this->get($subscriber->unsubscribeUrl())->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'unsubscribe'));

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriptionStatus::Confirmed)
        ->and($subscriber->fresh()->confirmed_at)->not->toBeNull()
        ->and($this->recorder->types())->toBe([ConversionEventType::NewsletterConfirmed])
        ->and($this->recorder->events[0]['attributes'])->toBe(['placement' => 'footer']);
});

it('does not count a second confirmation of the same address', function (): void {
    $subscriber = NewsletterSubscriber::factory()->confirmed()->create();

    $this->get($subscriber->confirmationUrl())->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'confirmed'));

    expect($this->recorder->events)->toBe([]);
});

it('never confirms an address from a tampered or expired link', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create();

    $invalidPage = fn (AssertableInertia $page): AssertableInertia => $page
        ->component('public/NewsletterStatus', false)
        ->where('status', 'invalid');

    $this->get($subscriber->confirmationUrl().'x')->assertForbidden()->assertInertia($invalidPage);

    $expired = $subscriber->confirmationUrl();
    $this->travel((int) config('asr.privacy.newsletter_confirmation_hours') + 1)->hours();
    $this->get($expired)->assertForbidden()->assertInertia($invalidPage);

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriptionStatus::Pending)
        ->and($this->recorder->events)->toBe([]);
});

it('shows the invalid page for a link to an address that no longer exists', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create();
    $link = $subscriber->confirmationUrl();
    $subscriber->delete();

    $this->get($link)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'invalid'));
});

it('asks for confirmation before unsubscribing, then deletes the address', function (): void {
    $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['locale' => Locale::Fr]);
    $link = $subscriber->unsubscribeUrl();

    $this->get($link)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/NewsletterStatus', false)
            ->where('status', 'unsubscribe')
            ->where('unsubscribeUrl', $link)
            ->where('app.locale', 'fr'));

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeTrue();

    $this->post($link)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('status', 'unsubscribed'));

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeFalse();
});

it('accepts the one-click unsubscribe POST without a CSRF token only with a valid signature', function (): void {
    $subscriber = NewsletterSubscriber::factory()->confirmed()->create();

    $this->withMiddleware()
        ->post(route('newsletter.unsubscribe.store', ['subscriber' => $subscriber]))
        ->assertForbidden();

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeTrue();

    $this->withMiddleware()
        ->post($subscriber->unsubscribeUrl())
        ->assertOk();

    expect(NewsletterSubscriber::query()->whereKey($subscriber->id)->exists())->toBeFalse();
});

it('answers 404 to sign-ups and confirmations while the newsletter module is off, but still unsubscribes', function (): void {
    $pending = NewsletterSubscriber::factory()->create();
    $confirmed = NewsletterSubscriber::factory()->confirmed()->create();

    setNewsletterFlag(false);

    $this->from('/')->post('/newsletter', newsletterPayload())->assertNotFound();
    $this->get($pending->confirmationUrl())->assertNotFound();
    $this->post($confirmed->unsubscribeUrl())->assertOk();

    expect(NewsletterSubscriber::query()->count())->toBe(1)
        ->and($pending->fresh()->status)->toBe(NewsletterSubscriptionStatus::Pending);
});
