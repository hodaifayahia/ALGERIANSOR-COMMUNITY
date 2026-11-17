<?php

use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;

/*
 * The narrative sections inside real page responses: every seeded T2 section is built by its own presenter (not the
 * fallback) and no `[TO FILL` text reaches a production page.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('renders the home page sections through the narrative presenters', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Page')
            ->where('sections.0.type', 'hero')
            ->has('sections.0.data.headline')
            ->where('sections.0.data.variant', 'a')
            ->etc());
});

it('renders an audience page with its header as the first section', function (): void {
    $this->get('/fr/for-students')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Page')
            ->where('sections.0.type', 'page_hero')
            ->where('sections.0.data.primary_href', '/register')
            ->etc());
});

it('publishes no placeholder text from the narrative sections in production mode', function (string $path): void {
    config(['asr.public_site.placeholder_environments' => []]);

    $response = $this->get($path)->assertOk();
    $sections = collect($response->viewData('page')['props']['sections'])
        ->whereIn('type', ['hero', 'who_we_are', 'partnership', 'feature_tour', 'audiences', 'how_it_works', 'live_impact', 'featured_now', 'app_showcase', 'final_cta', 'values_block', 'pillars', 'page_hero', 'use_cases', 'benefits', 'rich_text']);

    expect($sections)->not->toBeEmpty()
        ->and(json_encode($sections->all(), JSON_UNESCAPED_UNICODE))->not->toContain('[TO FILL');
})->with(['/', '/about', '/en/for-teachers', '/fr/impact', '/app']);
