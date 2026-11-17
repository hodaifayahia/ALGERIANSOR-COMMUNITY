<?php

use App\Models\NewsletterSubscriber;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

/*
 * The endpoints whose bodies other tracks own respond with their stub behaviour, so every route is wired before the
 * tracks start (contract §14 "Stubs Core must create").
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('serves an XML sitemap and a plain-text robots file', function (): void {
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('User-agent: *');
});

it('accepts tracking events at /_t with a 204', function (): void {
    $this->postJson('/_t', ['event' => 'page_view'])->assertNoContent();
});

it('has no APK to download yet', function (): void {
    $this->get('/app/download')->assertNotFound();
});

it('redirects OG image requests to the default OG image', function (): void {
    $this->get('/og/ar/home.png')->assertRedirect();
});

it('renders the fact sheet page', function (): void {
    $this->get('/fr/media-kit/fact-sheet')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/FactSheet', false)
            ->where('seo.robots', 'noindex,nofollow'));
});

it('goes back from the contact and newsletter forms', function (): void {
    $this->from('/contact')->post('/contact')->assertRedirect('/contact');
    $this->from('/')->post('/newsletter')->assertRedirect('/');
});

it('goes back with a translated error when the contact form is throttled', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->from('/contact')->post('/contact')->assertRedirect('/contact');
    }

    $this->from('/contact')->post('/contact')
        ->assertRedirect('/contact')
        ->assertSessionHasErrors(['message' => __('engagement.errors.rate_limited')]);
});

it('accepts the one-click unsubscribe POST without a CSRF token when the link is signed', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create();

    $this->withMiddleware()
        ->post(URL::signedRoute('newsletter.unsubscribe.store', ['subscriber' => $subscriber]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('public/NewsletterStatus', false));
});

it('refuses newsletter links without a valid signature', function (): void {
    $subscriber = NewsletterSubscriber::factory()->create();

    $this->get(route('newsletter.confirm', ['subscriber' => $subscriber]))->assertForbidden();
});

it('shows the invalid-link page for an unknown subscriber', function (): void {
    $this->get(URL::signedRoute('newsletter.confirm', ['subscriber' => '00000000-0000-4000-8000-000000000000']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/NewsletterStatus', false)
            ->where('status', 'invalid'));
});
