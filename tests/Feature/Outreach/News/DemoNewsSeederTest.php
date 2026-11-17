<?php

use App\Enums\NewsletterIssueStatus;
use App\Models\NewsletterIssue;
use App\Models\NewsPost;
use Database\Seeders\DemoNewsSeeder;
use Database\Seeders\DemoUserSeeder;

/*
 * The demo news (Phase 8 contract §12): demo environments only, idempotent; eight Arabic articles (six published of
 * which two featured, one scheduled, one draft) and two newsletter issues (one sent with counts only, one draft).
 */

it('seeds the demo news once, in the demo environments only', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    (new DemoNewsSeeder)->run();

    expect(NewsPost::query()->count())->toBe(0);

    app()->detectEnvironment(fn (): string => DemoUserSeeder::ENVIRONMENTS[0]);
    (new DemoNewsSeeder)->run();
    (new DemoNewsSeeder)->run();

    expect(NewsPost::query()->count())->toBe(8)
        ->and(NewsPost::query()->published()->count())->toBe(6)
        ->and(NewsPost::query()->published()->where('is_featured', true)->count())->toBe(2)
        ->and(NewsPost::query()->where('published_at', '>', now())->count())->toBe(1)
        ->and(NewsPost::query()->whereNull('published_at')->count())->toBe(1)
        ->and(NewsPost::query()->where('slug', DemoNewsSeeder::MARKER_SLUG)->sole()->getTranslation('title', 'fr'))->toStartWith('Lancement')
        ->and(NewsletterIssue::query()->where('status', NewsletterIssueStatus::Sent->value)->count())->toBe(1)
        ->and(NewsletterIssue::query()->where('status', NewsletterIssueStatus::Draft->value)->count())->toBe(1);
});
