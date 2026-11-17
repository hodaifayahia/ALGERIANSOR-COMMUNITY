<?php

use App\Jobs\RefreshPublicStats;
use App\Listeners\PublicSite\RecordPartnerApplicationConversion;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\Agreements\SettingsAgreementSource;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\Featured\FeaturedContentProvider;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use App\Support\PublicSite\Seo\SeoBuilder;
use App\Support\PublicSite\Stats\CachedPublicStats;
use App\Support\PublicSite\Stats\PublicStats;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use App\Support\PublicSite\Tracking\DatabaseConversionRecorder;
use App\Support\PublicSite\Tracking\HeroVariantResolver;
use App\Support\PublicSite\Tracking\SettingsHeroVariantResolver;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

/*
 * PublicSiteServiceProvider and routes/console.php wiring (contract §2.4 bindings, §4.3, §6.1, §7.2, §8.4).
 */

it('binds every extension point to its Phase 3 implementation', function (string $abstract, string $concrete): void {
    expect(app($abstract))->toBeInstanceOf($concrete);
})->with([
    [SeoBuilder::class, PageSeoBuilder::class],
    [PublicStats::class, CachedPublicStats::class],
    [ConversionRecorder::class, DatabaseConversionRecorder::class],
    [HeroVariantResolver::class, SettingsHeroVariantResolver::class],
    [AgreementSource::class, SettingsAgreementSource::class],
]);

it('keeps featured-content providers registered at boot and asks them first', function (): void {
    $provider = new class implements FeaturedContentProvider
    {
        public function items(string $locale, int $limit): array
        {
            return [['title' => "item-{$locale}"], ['title' => 'second']];
        }
    };

    app()->instance($provider::class, $provider);
    app(FeaturedContent::class)->extend(FeaturedContent::EVENTS, $provider::class);

    expect(app(FeaturedContent::class)->items(FeaturedContent::EVENTS, 'fr', 1))->toBe([['title' => 'item-fr']])
        ->and(app(FeaturedContent::class)->items(FeaturedContent::NEWS, 'fr', 3))->toBe([]);
});

it('registers the partner application conversion listener on the model event', function (): void {
    expect(Event::hasListeners('eloquent.created: App\\Models\\PartnerApplication'))->toBeTrue()
        ->and(collect(Event::getRawListeners()['eloquent.created: App\\Models\\PartnerApplication'] ?? []))
        ->toContain(RecordPartnerApplicationConversion::class);
});

it('schedules the public statistics every five minutes and the public data purge daily', function (): void {
    $events = collect(app(Schedule::class)->events());

    $stats = $events->first(fn ($event): bool => $event instanceof CallbackEvent && $event->description === RefreshPublicStats::class);
    $purge = $events->first(fn ($event): bool => str_contains((string) $event->command, 'asr:purge-public-data'));

    expect($stats?->expression)->toBe('*/5 * * * *')
        ->and($stats?->onOneServer)->toBeTrue()
        ->and($purge?->expression)->toBe('30 3 * * *');
});

it('throttles the public endpoints with named limiters', function (string $route, string $limiter): void {
    expect(app('router')->getRoutes()->getByName($route)?->gatherMiddleware())->toContain("throttle:{$limiter}");
})->with([
    ['contact.store', 'contact'],
    ['newsletter.subscribe', 'newsletter'],
    ['tracking.store', 'tracking'],
    ['app.download', 'downloads'],
    ['og.image', 'og'],
]);

it('drops excess tracking events silently', function (): void {
    foreach (range(1, 121) as $attempt) {
        $response = $this->postJson('/_t', ['event' => 'page_view']);
    }

    $response->assertNoContent();
});
