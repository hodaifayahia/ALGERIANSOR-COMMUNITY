<?php

use App\Models\Post;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Post attachments (Phase 4 contract §8.2, ADR P4-L): private disk, authorised per post, throttled.
 */

beforeEach(function (): void {
    Storage::fake('local');
    $this->world = CommunityWorld::create();
});

function attachPdf(Post $post): Media
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Media => $post
        ->addMediaFromString("%PDF-1.4\n%دليل\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF")
        ->usingFileName('guide.pdf')
        ->toMediaCollection(Post::ATTACHMENTS_COLLECTION));
}

it('stores attachments on the private disk and serves them to members who can view the post', function (): void {
    $world = $this->world;
    $media = attachPdf($world->posts['a']['resource']);

    expect($media->disk)->toBe('local');
    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());

    actingAs($world->outsider['a']);
    get(route('community.files.show', ['media' => $media->uuid]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload('guide.pdf');
});

it('answers 404 to members who cannot view the post', function (): void {
    $world = $this->world;
    $open = attachPdf($world->posts['a']['resource']);
    $invite = attachPdf($world->posts['a']['invite']);
    $hidden = attachPdf($world->posts['a']['hidden']);

    actingAs($world->student['b']);
    get(route('community.files.show', ['media' => $open->uuid]))->assertNotFound();

    actingAs($world->outsider['a']);
    get(route('community.files.show', ['media' => $invite->uuid]))->assertNotFound();
    get(route('community.files.show', ['media' => $hidden->uuid]))->assertNotFound();
    get(route('community.files.show', ['media' => (string) Str::uuid()]))->assertNotFound();

    actingAs($world->banned['a']);
    get(route('community.files.show', ['media' => $open->uuid]))->assertNotFound();
});

it('serves only post attachments and needs a signed-in member', function (): void {
    $world = $this->world;
    $media = attachPdf($world->posts['a']['resource']);

    get(route('community.files.show', ['media' => $media->uuid]))->assertRedirect();

    $media->forceFill(['collection_name' => 'other'])->save();
    actingAs($world->student['a']);
    get(route('community.files.show', ['media' => $media->uuid]))->assertNotFound();
});

it('throttles downloads per member', function (): void {
    config(['asr.community.limits.downloads_per_minute' => 2]);
    $world = $this->world;
    $media = attachPdf($world->posts['a']['resource']);
    actingAs($world->student['a']);

    get(route('community.files.show', ['media' => $media->uuid]))->assertOk();
    get(route('community.files.show', ['media' => $media->uuid]))->assertOk();
    get(route('community.files.show', ['media' => $media->uuid]))->assertTooManyRequests();
});
