<?php

use App\Enums\ConversionEventType;
use App\Http\Controllers\PublicSite\AppDownloadController;
use App\Models\AppRelease;
use App\Support\PublicSite\AppQrCode;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Http\Request;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * `GET /app/download` (contract §4.1, §8.5) and the QR code of the download URL (§2.4).
 */

beforeEach(function (): void {
    PagesFixtures::fakeDisks();

    $this->recorded = [];
    $recorded = &$this->recorded;

    app()->instance(ConversionRecorder::class, new class($recorded) implements ConversionRecorder
    {
        /**
         * @param  list<array{0: ConversionEventType, 1: array<string, mixed>}>  $recorded
         */
        public function __construct(private array &$recorded) {}

        public function record(ConversionEventType $type, Request $request, array $attributes = []): void
        {
            $this->recorded[] = [$type, $attributes];
        }
    });
});

it('answers 404 while no release is published', function (): void {
    AppRelease::factory()->withApk()->create();

    $this->get(route('app.download'))->assertNotFound();
});

it('streams the current APK with the Android content type and counts the download', function (): void {
    PagesFixtures::publishedRelease(['version_code' => 1]);
    $current = PagesFixtures::publishedRelease(['version_name' => '2.1.0', 'version_code' => 2]);

    $response = $this->get(route('app.download'));

    $response->assertOk()
        ->assertHeader('Content-Type', AppDownloadController::CONTENT_TYPE)
        ->assertDownload('asr-2.1.0.apk');

    expect($current->fresh()?->download_count)->toBe(1)
        ->and($this->recorded)->toHaveCount(1)
        ->and($this->recorded[0][0])->toBe(ConversionEventType::ApkDownload);
});

it('counts a download with Range bytes=0- but not a resumed range', function (): void {
    $release = PagesFixtures::publishedRelease();

    $this->get(route('app.download'), ['Range' => 'bytes=0-'])->assertSuccessful();
    $this->get(route('app.download'), ['Range' => 'bytes=10-'])->assertStatus(206);

    expect($release->fresh()?->download_count)->toBe(1)
        ->and($this->recorded)->toHaveCount(1);
});

it('decides which requests count as a download', function (string $method, ?string $range, bool $counts): void {
    $request = Request::create('/app/download', $method);

    if ($range !== null) {
        $request->headers->set('Range', $range);
    }

    expect(AppDownloadController::countsAsDownload($request))->toBe($counts);
})->with([
    'get' => ['GET', null, true],
    'from zero' => ['GET', 'bytes=0-', true],
    'from zero with spaces' => ['GET', ' bytes = 0 - ', true],
    'resume' => ['GET', 'bytes=1000-', false],
    'first bytes only' => ['GET', 'bytes=0-499', false],
    'head' => ['HEAD', null, false],
]);

it('renders the download URL as a scannable SVG QR code', function (): void {
    $svg = AppQrCode::svg(route('app.download'));

    expect($svg)->toStartWith('<svg')
        ->toContain('<path')
        ->not->toContain('<?xml')
        ->and(AppQrCode::svg('https://example.test', 10))->toContain('width="96"');
});
